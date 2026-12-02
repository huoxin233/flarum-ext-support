<?php

namespace LinkRobins\Support;

use Flarum\User\Exception\NotAuthenticatedException;
use Flarum\User\User;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Exception\SupportApiException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Shared creation flow for support replies (used both by CreateReplyController
 * and atomically by CreateTicketController for the opening message).
 */
class SupportReplyCreator
{
    public function __construct(
        protected TranslatorInterface $translator,
    ) {
    }

    public function create(User $actor, SupportTicket $ticket, ?string $rawContent, bool $isInternalNote = false): SupportReply
    {
        if ($actor->isGuest()) {
            throw new NotAuthenticatedException();
        }

        $actor->assertCan('reply', $ticket);

        if (! is_string($rawContent) || trim($rawContent) === '') {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.reply_content_required'), 400);
        }

        $reply = new SupportReply();
        $reply->ticket_id = $ticket->id;
        $reply->user_id = $actor->id;
        $reply->setRelation('user', $actor);
        $reply->setRelation('ticket', $ticket);
        $reply->setContentAttribute($rawContent, $actor);

        $parsed = $reply->parsed_content;
        if ($parsed === null || $parsed === '' || trim(strip_tags($parsed)) === '') {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.reply_content_required'), 400);
        }

        $internal = false;
        if ($isInternalNote && SupportAbilities::isStaff($actor) && ! UserState::isSuspended($actor)) {
            $internal = true;
        }
        $reply->is_internal_note = $internal;

        $reply->save();

        return $reply;
    }
}
