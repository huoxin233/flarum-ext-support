<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Group\Group;
use Flarum\User\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\SupportCategory;
use LinkRobins\Support\TicketType\AppealTicketType;
use LinkRobins\Support\TicketType\StandardTicketType;
use LinkRobins\Support\TicketType\TicketTypeManager;
use LinkRobins\Support\Exception\SupportApiException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Shared attribute & relationship hydration/validation for category create and update.
 */
class CategoryPayloadHandler
{
    public function __construct(
        protected TranslatorInterface $translator,
        protected TicketTypeManager $ticketTypes,
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public function applyAndSave(SupportCategory $cat, array $body, User $actor): SupportCategory
    {
        $attributes = (array) Arr::get($body, 'data.attributes', []);
        $relationships = (array) Arr::get($body, 'data.relationships', []);

        if (array_key_exists('name', $attributes)) {
            $trimmed = is_string($attributes['name']) ? trim($attributes['name']) : '';
            if (mb_strlen($trimmed) > 120) {
                $trimmed = mb_substr($trimmed, 0, 120);
            }
            $cat->name = $trimmed;
            if (empty($cat->slug)) {
                $cat->slug = Str::slug($trimmed) ?: 'category';
            }
        }

        if (array_key_exists('slug', $attributes)) {
            $trimmed = is_string($attributes['slug']) ? trim($attributes['slug']) : '';
            if ($trimmed !== '') {
                $cat->slug = Str::slug(mb_substr($trimmed, 0, 120)) ?: 'category';
            }
        }

        if (array_key_exists('description', $attributes)) {
            $cat->description = $attributes['description'] !== null ? (string) $attributes['description'] : null;
        }

        if (array_key_exists('color', $attributes)) {
            $trimmed = is_string($attributes['color']) ? trim($attributes['color']) : '';
            if ($trimmed === '') {
                $cat->color = null;
            } elseif (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $trimmed)) {
                $cat->color = $trimmed;
            }
        }

        if (array_key_exists('icon', $attributes)) {
            $trimmed = is_string($attributes['icon']) ? trim($attributes['icon']) : '';
            if ($trimmed === '') {
                $cat->icon = null;
            } elseif (preg_match('/^[a-z0-9 \-]+$/', $trimmed)) {
                $cat->icon = $trimmed;
            }
        }

        if (array_key_exists('position', $attributes)) {
            $cat->position = (int) $attributes['position'];
        }

        // Handle legacy isAppeal before explicit ticketType so ticketType wins when both are sent.
        if (array_key_exists('isAppeal', $attributes)) {
            if ($attributes['isAppeal']) {
                $cat->ticket_type = AppealTicketType::ID;
            } elseif ($cat->ticketType()->isAppeal()) {
                $cat->ticket_type = StandardTicketType::ID;
            }
        }

        if (array_key_exists('ticketType', $attributes)) {
            $id = is_string($attributes['ticketType']) ? trim($attributes['ticketType']) : '';
            if ($id === '') {
                $id = StandardTicketType::ID;
            }
            if (! $this->ticketTypes->has($id)) {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.unknown_ticket_type'));
            }
            $cat->ticket_type = $id;
        }

        if (array_key_exists('allowedGroupIds', $attributes)) {
            $val = $attributes['allowedGroupIds'];
            if (is_array($val)) {
                $ids = array_values(array_filter(array_map('intval', $val), fn ($id) => $id > 0));
                $cat->allowed_group_ids = empty($ids) ? null : $ids;
            } else {
                $cat->allowed_group_ids = null;
            }
        }

        if (array_key_exists('isSilent', $attributes) && $actor->can('manageCategories')) {
            $cat->is_silent = (bool) $attributes['isSilent'];
        }

        $sentAssignee = Arr::get($relationships, 'defaultAssignee.data') !== null;
        $sentGroup = Arr::get($relationships, 'defaultAssignedGroup.data') !== null;

        if (array_key_exists('defaultAssignee', $relationships) && $actor->can('manageCategories')) {
            $relData = Arr::get($relationships, 'defaultAssignee.data');
            if ($relData === null) {
                $cat->default_assignee_id = null;
            } else {
                $targetId = is_array($relData) && isset($relData['id']) ? (int) $relData['id'] : 0;
                if (! $targetId) {
                    $cat->default_assignee_id = null;
                } else {
                    $target = User::query()->find($targetId);
                    if (! $target || ! SupportAbilities::isStaff($target)) {
                        throw new SupportApiException($this->translator->trans('linkrobins-support.api.default_assignee_staff_only'));
                    }
                    $cat->default_assignee_id = $targetId;
                }
            }
        }

        if (array_key_exists('defaultAssignedGroup', $relationships) && $actor->can('manageCategories')) {
            $relData = Arr::get($relationships, 'defaultAssignedGroup.data');
            if ($relData === null) {
                $cat->default_assigned_group_id = null;
            } else {
                $targetId = is_array($relData) && isset($relData['id']) ? (int) $relData['id'] : 0;
                if (! $targetId) {
                    $cat->default_assigned_group_id = null;
                } else {
                    Group::query()->findOrFail($targetId);
                    $cat->default_assigned_group_id = $targetId;
                }
            }
        }

        if ($cat->is_silent) {
            if ($sentAssignee || $sentGroup) {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.routing_mode_conflict'));
            }
            $cat->default_assignee_id = null;
            $cat->default_assigned_group_id = null;
        } elseif ($cat->default_assignee_id !== null && $cat->default_assigned_group_id !== null) {
            if ($sentAssignee && $sentGroup) {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.routing_mode_conflict'));
            }
            if ($sentAssignee) {
                $cat->default_assigned_group_id = null;
            } elseif ($sentGroup) {
                $cat->default_assignee_id = null;
            }
        }

        $cat->save();
        $cat->loadCount('tickets');

        return $cat;
    }
}
