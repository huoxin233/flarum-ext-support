<?php

namespace LinkRobins\Support\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use InvalidArgumentException;
use LinkRobins\Support\SupportSavedReply;

class SupportSavedReplySerializer extends AbstractSerializer
{
    /**
     * {@inheritdoc}
     */
    protected $type = 'linkrobins-support-saved-replies';

    /**
     * {@inheritdoc}
     *
     * @param object|array<string, mixed> $savedReply
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($savedReply): array
    {
        if (! ($savedReply instanceof SupportSavedReply)) {
            throw new InvalidArgumentException(
                self::class.' can only serialize instances of '.SupportSavedReply::class
            );
        }

        return [
            'title'    => $savedReply->title,
            'content'  => $savedReply->content,
            'position' => $savedReply->position !== null ? (int) $savedReply->position : null,
        ];
    }
}
