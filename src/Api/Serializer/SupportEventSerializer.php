<?php

namespace LinkRobins\Support\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use InvalidArgumentException;
use LinkRobins\Support\SupportEvent;
use Tobscure\JsonApi\Relationship;

class SupportEventSerializer extends AbstractSerializer
{
    /**
     * {@inheritdoc}
     */
    protected $type = 'linkrobins-support-events';

    /**
     * {@inheritdoc}
     *
     * @param object|array<string, mixed> $event
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($event): array
    {
        if (! ($event instanceof SupportEvent)) {
            throw new InvalidArgumentException(
                self::class.' can only serialize instances of '.SupportEvent::class
            );
        }

        return [
            'type'        => $event->type,
            'fromStatus'  => $event->from_status,
            'toStatus'    => $event->to_status,
            'hadAssignee' => $event->from_user_id !== null,
            'hasAssignee' => $event->to_user_id !== null,
            'isAutomatic' => (bool) $event->is_automatic,
            'createdAt'   => $this->formatDate($event->created_at),
        ];
    }

    /**
     * @param mixed $event
     */
    protected function user($event): ?Relationship
    {
        return $this->hasOne($event, BasicUserSerializer::class);
    }

    /**
     * @param mixed $event
     */
    protected function fromUser($event): ?Relationship
    {
        return $this->hasOne($event, BasicUserSerializer::class);
    }

    /**
     * @param mixed $event
     */
    protected function toUser($event): ?Relationship
    {
        return $this->hasOne($event, BasicUserSerializer::class);
    }

    /**
     * @param mixed $event
     */
    protected function ticket($event): ?Relationship
    {
        return $this->hasOne($event, SupportTicketSerializer::class);
    }
}
