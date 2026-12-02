<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Foundation\ValidationException;
use Illuminate\Support\Arr;
use LinkRobins\Support\SupportSavedReply;

class SavedReplyPayloadHandler
{
    /**
     * @param array<string, mixed> $body
     */
    public function applyAndSave(SupportSavedReply $savedReply, array $body, bool $isCreate): SupportSavedReply
    {
        $attributes = (array) Arr::get($body, 'data.attributes', []);

        if ($isCreate || array_key_exists('title', $attributes)) {
            $title = isset($attributes['title']) && is_string($attributes['title']) ? $attributes['title'] : '';
            $len = mb_strlen($title);
            if ($len < 1 || $len > 100) {
                throw new ValidationException(['title' => 'Title must be between 1 and 100 characters.']);
            }
            $savedReply->title = $title;
        }

        if ($isCreate || array_key_exists('content', $attributes)) {
            $content = isset($attributes['content']) && is_string($attributes['content']) ? $attributes['content'] : '';
            $len = mb_strlen($content);
            if ($len < 1 || $len > 10000) {
                throw new ValidationException(['content' => 'Content must be between 1 and 10000 characters.']);
            }
            $savedReply->content = $content;
        }

        if (array_key_exists('position', $attributes)) {
            $savedReply->position = $attributes['position'] !== null && $attributes['position'] !== ''
                ? (int) $attributes['position']
                : null;
        }

        $savedReply->save();

        return $savedReply;
    }
}
