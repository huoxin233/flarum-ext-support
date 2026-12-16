<?php

namespace LinkRobins\Support\Api\Controller;

use Carbon\Carbon;
use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Flarum\User\User;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Events\Dispatcher as Events;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Api\Serializer\SupportTicketSerializer;
use LinkRobins\Support\Event\TicketChanged;
use LinkRobins\Support\Job\NotifyAssigned;
use LinkRobins\Support\Job\NotifyStatusChanged;
use LinkRobins\Support\SupportServiceProvider;
use LinkRobins\Support\SupportTicket;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobscure\JsonApi\Document;
use LinkRobins\Support\Exception\SupportApiException;

class UpdateTicketController extends AbstractShowController
{
    public $serializer = SupportTicketSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'category', 'assignedStaff'];

    public function __construct(
        protected TranslatorInterface $translator,
        protected Dispatcher $bus,
        protected Events $events,
        protected LoggerInterface $log,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $ticket = SupportTicket::withTrashed()->findOrFail($id);

        $actor->assertCan('update', $ticket);

        $isStaff = SupportAbilities::isStaff($actor);
        $body = (array) $request->getParsedBody();
        $attributes = (array) Arr::get($body, 'data.attributes', []);
        $relationships = (array) Arr::get($body, 'data.relationships', []);

        $beforeStatus = $ticket->status;
        $beforeAssignee = $ticket->assigned_staff_id === null ? null : (int) $ticket->assigned_staff_id;

        if ($isStaff && array_key_exists('subject', $attributes)) {
            $trimmed = is_string($attributes['subject']) ? trim($attributes['subject']) : '';
            if ($trimmed === '') {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.subject_required'));
            }
            if (mb_strlen($trimmed) > 200) {
                $trimmed = mb_substr($trimmed, 0, 200);
            }
            $ticket->subject = $trimmed;
        }

        if (array_key_exists('status', $attributes) && is_string($attributes['status'])) {
            $status = $attributes['status'];
            if (in_array($status, SupportTicket::ALL_STATUSES, true)) {
                if ($isStaff) {
                    $ticket->changeStatus($status, $actor);
                } elseif ($ticket->ownerMayReopen($actor) && $status === SupportTicket::STATUS_OPEN) {
                    $ticket->changeStatus($status, $actor);
                } elseif ($ticket->ownerMayConfirmSolved($actor) && $status === SupportTicket::STATUS_CLOSED) {
                    $ticket->changeStatus($status, $actor);
                }
            }
        }

        if ($isStaff && array_key_exists('priority', $attributes)) {
            $priority = $attributes['priority'];
            if (is_string($priority) && in_array($priority, SupportTicket::ALL_PRIORITIES, true)) {
                $ticket->priority = $priority;
            }
        }

        if ($isStaff && array_key_exists('decision', $attributes)) {
            $decision = $attributes['decision'];
            if ($decision === null || is_string($decision)) {
                $ticket->changeDecision($decision, $actor);
            }
        }

        if ($isStaff && array_key_exists('isDeleted', $attributes)) {
            $deleted = (bool) $attributes['isDeleted'];
            if ($deleted && $ticket->deleted_at === null) {
                $ticket->deleted_at = Carbon::now();
            } elseif (! $deleted && $ticket->deleted_at !== null) {
                $ticket->deleted_at = null;
            }
        }

        if ($isStaff && array_key_exists('assignedStaff', $relationships)) {
            $relData = Arr::get($relationships, 'assignedStaff.data');
            if ($relData === null) {
                $ticket->assignTo(null, $actor);
            } else {
                $targetId = is_array($relData) && isset($relData['id']) ? (int) $relData['id'] : 0;
                if ($targetId) {
                    $target = User::query()->find($targetId);
                    if (! $target || ! SupportAbilities::isStaff($target)) {
                        throw new SupportApiException($this->translator->trans('linkrobins-support.api.assign_staff_only'));
                    }
                    $ticket->assignTo($target, $actor);
                }
            }
        }

        if ($isStaff && array_key_exists('category', $relationships)) {
            $relData = Arr::get($relationships, 'category.data');
            $catId = is_array($relData) && isset($relData['id']) ? (int) $relData['id'] : 0;
            if ($catId) {
                $ticket->category_id = $catId;
                if ($ticket->isDirty('category_id')) {
                    $ticket->unsetRelation('category');
                }
            }
        }

        if ($ticket->isDirty('decision')) {
            $category = $ticket->currentCategory();
            $newDecision = $ticket->decision;

            if ($newDecision !== null) {
                $allowed = $category ? $category->ticketType()->allowedDecisions() : SupportTicket::ALL_DECISIONS;
                if (! in_array($newDecision, $allowed, true)) {
                    throw new SupportApiException($this->translator->trans('linkrobins-support.api.decision_not_allowed'));
                }
            }

            if ($category) {
                $rawOriginal = $ticket->getOriginal('decision');
                $oldDecision = is_string($rawOriginal) ? $rawOriginal : null;
                $category->ticketType()->onDeciding($ticket, $newDecision, $oldDecision, $actor);
            }
        }

        $ticket->save();

        $changes = $ticket->getChanges();
        if (array_key_exists('status', $changes) && $changes['status'] !== $beforeStatus) {
            $this->bus->dispatch(new NotifyStatusChanged(
                (int) $ticket->id,
                (string) $changes['status'],
                $beforeStatus,
                (int) $actor->id,
            ));
        }

        $newAssignee = array_key_exists('assigned_staff_id', $changes)
            ? ($changes['assigned_staff_id'] === null ? null : (int) $changes['assigned_staff_id'])
            : null;
        if ($newAssignee !== null && $newAssignee !== $beforeAssignee) {
            $this->bus->dispatch(new NotifyAssigned((int) $ticket->id, (int) $actor->id));
        }

        if ($ticket->wasChanged()) {
            $ticket->raise(new TicketChanged($ticket, $actor));
        }

        foreach ($ticket->releaseEvents() as $event) {
            SupportServiceProvider::dispatchAfterCommit($this->events, $event, $this->log);
        }

        $fresh = SupportTicket::query()->select('linkrobins_support_tickets.*')
            ->with(['category' => fn ($q) => $q->withCount('tickets')]);
        ListTicketsController::applyVisibilityAndCounts($fresh, $actor);
        $loaded = $fresh->find($ticket->id) ?? $ticket;
        $this->loadRelations(new Collection([$loaded]), $this->extractInclude($request), $request);

        return $loaded;
    }
}
