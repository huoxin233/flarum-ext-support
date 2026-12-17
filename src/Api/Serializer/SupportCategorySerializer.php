<?php

namespace LinkRobins\Support\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use Flarum\Api\Serializer\GroupSerializer;
use InvalidArgumentException;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\SupportCategory;
use LinkRobins\Support\TicketType\StandardTicketType;
use Tobscure\JsonApi\Relationship;

class SupportCategorySerializer extends AbstractSerializer
{
    /**
     * {@inheritdoc}
     */
    protected $type = 'linkrobins-support-categories';

    /**
     * {@inheritdoc}
     *
     * @param object|array<string, mixed> $category
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($category): array
    {
        if (! ($category instanceof SupportCategory)) {
            throw new InvalidArgumentException(
                self::class.' can only serialize instances of '.SupportCategory::class
            );
        }

        $attributes = [
            'name'             => $category->name,
            'slug'             => $category->slug,
            'description'      => $category->description,
            'color'            => $category->color,
            'icon'             => $category->icon,
            'position'         => (int) $category->position,
            'isAppeal'         => $category->ticketType()->isAppeal(),
            'ticketType'       => $category->ticket_type ?: StandardTicketType::ID,
            'requiresMessage'  => $category->ticketType()->requiresMessage(),
            'allowedDecisions' => array_values($category->ticketType()->allowedDecisions()),
            'allowedGroupIds'  => $category->allowed_group_ids,
            'canCreate'        => $category->canCreate($this->actor),
            'ticketCount'      => (int) ($category->tickets_count ?? $category->tickets()->count()),
            'createdAt'        => $this->formatDate($category->created_at),
            'updatedAt'        => $this->formatDate($category->updated_at),
        ];

        if (SupportAbilities::isStaff($this->actor)) {
            $attributes['isSilent'] = (bool) $category->is_silent;
        }

        return $attributes;
    }

    /**
     * @param mixed $category
     */
    protected function defaultAssignee($category): ?Relationship
    {
        if (! SupportAbilities::isStaff($this->actor)) {
            return null;
        }

        return $this->hasOne($category, BasicUserSerializer::class);
    }

    /**
     * @param mixed $category
     */
    protected function defaultAssignedGroup($category): ?Relationship
    {
        if (! SupportAbilities::isStaff($this->actor)) {
            return null;
        }

        return $this->hasOne($category, GroupSerializer::class);
    }
}
