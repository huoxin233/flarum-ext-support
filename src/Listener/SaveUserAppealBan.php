<?php

namespace LinkRobins\Support\Listener;

use Flarum\User\Event\Saving;
use Illuminate\Support\Arr;

/**
 * Persists `supportAppealBanned` when PATCHed on `/api/users/{id}` by a
 * moderator with `lr-support.manage_appeal_bans`.
 */
class SaveUserAppealBan
{
    public function handle(Saving $event): void
    {
        $attributes = Arr::get($event->data, 'attributes', []);

        if (! array_key_exists('supportAppealBanned', $attributes)) {
            return;
        }

        $event->actor->assertPermission(
            ! $event->actor->isGuest() && $event->actor->hasPermission('lr-support.manage_appeal_bans')
        );

        $event->user->setAttribute('support_appeal_banned', (bool) $attributes['supportAppealBanned']);
    }
}
