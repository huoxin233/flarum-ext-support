<?php

namespace LinkRobins\Support\Api\Controller;

use Carbon\Carbon;
use Flarum\Api\Controller\AbstractCreateController;
use Flarum\Http\RequestUtil;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportTicketSerializer;
use LinkRobins\Support\Exception\SupportApiException;
use LinkRobins\Support\RateLimiter;
use LinkRobins\Support\SupportCategory;
use LinkRobins\Support\SupportReplyCreator;
use LinkRobins\Support\SupportTicket;
use LinkRobins\Support\Throttler\TicketCreationThrottler;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobscure\JsonApi\Document;

class CreateTicketController extends AbstractCreateController
{
    public $serializer = SupportTicketSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'category', 'assignedStaff'];

    public function __construct(
        protected RateLimiter $rateLimiter,
        protected TicketCreationThrottler $throttler,
        protected SupportReplyCreator $replyCreator,
        protected TranslatorInterface $translator,
        protected LoggerInterface $log,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();
        $actor->assertCan('createTicket');

        $body = (array) $request->getParsedBody();
        $data = (array) Arr::get($body, 'data', []);
        $attributes = (array) Arr::get($data, 'attributes', []);

        $rawSubject = Arr::get($attributes, 'subject');
        $subject = is_string($rawSubject) ? trim($rawSubject) : '';
        if ($subject === '') {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.subject_required'), 400);
        }
        if (mb_strlen($subject) > 200) {
            $subject = mb_substr($subject, 0, 200);
        }

        $firstPost = Arr::get($attributes, 'firstPost');
        $firstPost = is_string($firstPost) ? $firstPost : null;

        $categoryRel = Arr::get($data, 'relationships.category.data.id');
        $category = is_numeric($categoryRel)
            ? SupportCategory::query()->with('defaultAssignee.groups')->find((int) $categoryRel)
            : null;
        if (! $category) {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.category_required'), 400);
        }

        $rate = $this->rateLimiter->check($actor, $category);
        if (! $rate['ok']) {
            throw new SupportApiException($this->rateLimiter->describe($rate), 403);
        }

        if (! $category->canCreate($actor)) {
            throw new SupportApiException(
                $this->translator->trans('linkrobins-support.api.category_not_permitted'),
                403
            );
        }

        $ticket = SupportTicket::query()->getConnection()->transaction(function () use ($actor, $category, $subject, $firstPost, $data) {
            User::query()->whereKey($actor->id)->lockForUpdate()->first();

            $freshRate = $this->rateLimiter->check($actor, $category, fresh: true);
            if (! $freshRate['ok']) {
                throw new SupportApiException($this->rateLimiter->describe($freshRate), 403);
            }

            $ticket = new SupportTicket();
            $ticket->user_id = $actor->id;
            $ticket->setRelation('user', $actor);
            $ticket->category_id = $category->id;
            $ticket->setRelation('category', $category);
            $ticket->subject = $subject;

            if ($assignee = $category->effectiveDefaultAssignee()) {
                $ticket->assigned_staff_id = $assignee->id;
                $ticket->setRelation('assignedStaff', $assignee);
            }

            $ticket->status = SupportTicket::STATUS_OPEN;
            $ticket->decision = $category->ticketType()->initialDecision($ticket);
            $ticket->last_reply_at = Carbon::now();

            $category->ticketType()->onCreating($ticket, $data, $actor);

            $ticket->save();

            $hasFirstPost = is_string($firstPost) && trim($firstPost) !== '';
            if ($category->ticketType()->requiresMessage() || $hasFirstPost) {
                $this->replyCreator->create($actor, $ticket, $firstPost, false);
            }

            $category->ticketType()->onCreated($ticket, $data, $actor);

            return $ticket;
        });

        try {
            $this->rateLimiter->clearUserQuotaCache($actor);
        } catch (\Throwable $e) {
            $this->log->warning('[linkrobins/support] failed to clear quota cache after ticket create', [
                'user_id'   => $actor->id,
                'exception' => $e,
            ]);
        }

        try {
            $this->throttler->recordHit($actor);
        } catch (\Throwable $e) {
            $this->log->warning('[linkrobins/support] failed to record throttle hit after ticket create', [
                'user_id'   => $actor->id,
                'exception' => $e,
            ]);
        }

        $fresh = SupportTicket::query()->select('linkrobins_support_tickets.*')
            ->with(['category' => fn ($q) => $q->withCount('tickets')]);
        ListTicketsController::applyVisibilityAndCounts($fresh, $actor);
        $loaded = $fresh->find($ticket->id) ?? $ticket;
        $this->loadRelations(new Collection([$loaded]), $this->extractInclude($request), $request);

        return $loaded;
    }
}
