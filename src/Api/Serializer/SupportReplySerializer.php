<?php

namespace LinkRobins\Support\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use InvalidArgumentException;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\SupportReply;
use Psr\Log\LoggerInterface;
use Tobscure\JsonApi\Relationship;

class SupportReplySerializer extends AbstractSerializer
{
    /**
     * {@inheritdoc}
     */
    protected $type = 'linkrobins-support-replies';

    public function __construct(
        protected LoggerInterface $log,
    ) {
    }

    /**
     * {@inheritdoc}
     *
     * @param object|array<string, mixed> $reply
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($reply): array
    {
        if (! ($reply instanceof SupportReply)) {
            throw new InvalidArgumentException(
                self::class.' can only serialize instances of '.SupportReply::class
            );
        }

        $isStaff = ! $this->actor->isGuest() && SupportAbilities::isStaff($this->actor);

        $contentHtml = '';
        try {
            $contentHtml = $reply->formatContent($this->request);
        } catch (\Throwable $e) {
            $this->log->warning('[linkrobins/support] formatContent failed', ['exception' => $e]);
        }

        return [
            'content'        => $reply->content,
            'contentHtml'    => $contentHtml,
            'isInternalNote' => (bool) $reply->is_internal_note,
            'createdAt'      => $this->formatDate($reply->created_at),
            'updatedAt'      => $this->formatDate($reply->updated_at),
            'editedAt'       => $this->formatDate($reply->edited_at),
            'deletedAt'      => $this->formatDate($reply->deleted_at),
            'canEdit'        => $isStaff,
            'canDelete'      => $isStaff,
            'isDeleted'      => $reply->deleted_at !== null,
        ];
    }

    /**
     * @param mixed $reply
     */
    protected function user($reply): ?Relationship
    {
        return $this->hasOne($reply, BasicUserSerializer::class);
    }

    /**
     * @param mixed $reply
     */
    protected function editedBy($reply): ?Relationship
    {
        return $this->hasOne($reply, BasicUserSerializer::class);
    }

    /**
     * @param mixed $reply
     */
    protected function ticket($reply): ?Relationship
    {
        return $this->hasOne($reply, SupportTicketSerializer::class);
    }
}
