<?php

namespace LinkRobins\Support\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use InvalidArgumentException;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\SupportTicket;
use Tobscure\JsonApi\Relationship;

class SupportTicketSerializer extends AbstractSerializer
{
    /**
     * {@inheritdoc}
     */
    protected $type = 'linkrobins-support-tickets';

    /**
     * {@inheritdoc}
     *
     * @param object|array<string, mixed> $ticket
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($ticket): array
    {
        if (! ($ticket instanceof SupportTicket)) {
            throw new InvalidArgumentException(
                self::class.' can only serialize instances of '.SupportTicket::class
            );
        }

        $actor = $this->actor;
        $isStaff = ! $actor->isGuest() && SupportAbilities::isStaff($actor);

        $attributes = [
            'subject'             => $ticket->subject,
            'status'              => $ticket->status,
            'decision'            => $ticket->decision,
            'createdAt'           => $this->formatDate($ticket->created_at),
            'updatedAt'           => $this->formatDate($ticket->updated_at),
            'lastReplyAt'         => $this->formatDate($ticket->last_reply_at),
            'replyCount'          => $this->resolveReplyCount($ticket, $isStaff),
            'isUnread'            => (bool) ($ticket->is_unread ?? false),
            'canReply'            => $this->canAbility('reply', $ticket),
            'canReopen'           => $this->canReopen($ticket, $isStaff),
            'canConfirmSolved'    => $ticket->ownerMayConfirmSolved($actor),
            'canUpdate'           => $this->canAbility('update', $ticket),
            'canPostInternalNote' => $this->canAbility('postInternalNote', $ticket),
            'canDelete'           => $this->canAbility('delete', $ticket),
            'isDeleted'           => $ticket->deleted_at !== null,
            'deletedAt'           => $this->formatDate($ticket->deleted_at),
        ];

        if ($isStaff) {
            $attributes['priority'] = $ticket->priority;
        }

        return $attributes;
    }

    protected function resolveReplyCount(SupportTicket $ticket, bool $isStaff): int
    {
        $col = $isStaff ? 'reply_count_all' : 'reply_count_public';
        if (isset($ticket->$col)) {
            return (int) $ticket->$col;
        }

        $query = $ticket->replies();
        if (! $isStaff) {
            $query->where('is_internal_note', false);
        }

        return $query->count();
    }

    protected function canReopen(SupportTicket $ticket, bool $isStaff): bool
    {
        if ($this->actor->isGuest() || $ticket->status !== SupportTicket::STATUS_CLOSED) {
            return false;
        }

        return $isStaff || $ticket->ownerMayReopen($this->actor);
    }

    protected function canAbility(string $ability, SupportTicket $ticket): bool
    {
        if ($this->actor->isGuest()) {
            return false;
        }

        try {
            return $this->actor->can($ability, $ticket);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param mixed $ticket
     */
    protected function user($ticket): ?Relationship
    {
        return $this->hasOne($ticket, BasicUserSerializer::class);
    }

    /**
     * @param mixed $ticket
     */
    protected function assignedStaff($ticket): ?Relationship
    {
        return $this->hasOne($ticket, BasicUserSerializer::class);
    }

    /**
     * @param mixed $ticket
     */
    protected function category($ticket): ?Relationship
    {
        return $this->hasOne($ticket, SupportCategorySerializer::class);
    }
}
