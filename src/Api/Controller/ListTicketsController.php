<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractListController;
use Flarum\Http\RequestUtil;
use Flarum\Http\UrlGenerator;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Api\Serializer\SupportTicketSerializer;
use LinkRobins\Support\SupportReply;
use LinkRobins\Support\SupportTicket;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListTicketsController extends AbstractListController
{
    public $serializer = SupportTicketSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'category', 'assignedStaff'];

    /** @var list<string> */
    public $sortFields = ['lastReplyAt', 'createdAt', 'latest', 'newest', 'oldest'];

    /** @var array<string, string> */
    public $sort = ['lastReplyAt' => 'desc'];

    public $limit = 25;

    public $maxLimit = 100;

    public function __construct(
        protected UrlGenerator $url,
    ) {
    }

    /**
     * @param Builder<SupportTicket> $query
     */
    public static function applyVisibilityAndCounts(Builder $query, User $actor): bool
    {
        $query->withCount([
            'replies as reply_count_all',
            'replies as reply_count_public' => fn ($q) => $q->where('is_internal_note', false),
        ]);

        if ($actor->isGuest()) {
            $query->whereRaw('1 = 0');
            return false;
        }

        $isStaff = SupportAbilities::isStaff($actor);
        SupportTicket::withUnreadFor($query, $actor, $isStaff);

        if ($isStaff) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
            return true;
        }

        $query->where('linkrobins_support_tickets.user_id', (int) $actor->id);

        return false;
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $filters = $this->extractFilter($request);
        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);
        $include = $this->extractInclude($request);

        $query = SupportTicket::query()->select('linkrobins_support_tickets.*');
        $query->with(['category' => fn ($q) => $q->withCount('tickets')]);

        $isStaff = static::applyVisibilityAndCounts($query, $actor);

        if ($isStaff) {
            $query->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'low' THEN 2 ELSE 1 END");
        }

        $this->applyFilters($query, $filters, $actor, $isStaff);
        $this->applySort($query, $request);

        $tickets = $query->skip($offset)->take($limit + 1)->get();
        $hasMore = $tickets->count() > $limit;
        if ($hasMore) {
            $tickets->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('linkrobins-support-tickets.index'),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMore ? null : 0
        );

        $this->loadRelations($tickets, $include, $request);

        return $tickets;
    }

    /**
     * @param Builder<SupportTicket> $query
     * @param array<string, mixed> $filters
     */
    protected function applyFilters(Builder $query, array $filters, User $actor, bool $isStaff): void
    {
        $splitKey = static function (string $rawKey): array {
            if (str_starts_with($rawKey, '-')) {
                return [substr($rawKey, 1), true];
            }
            return [$rawKey, false];
        };

        foreach ($filters as $rawKey => $value) {
            if (! is_string($rawKey)) {
                continue;
            }
            [$key, $negate] = $splitKey($rawKey);

            if ($key === 'mine' && in_array((string) $value, ['1', 'true'], true)) {
                $negate
                    ? $query->where('linkrobins_support_tickets.user_id', '!=', (int) $actor->id)
                    : $query->where('linkrobins_support_tickets.user_id', (int) $actor->id);
            } elseif ($key === 'status' && is_string($value) && in_array($value, SupportTicket::ALL_STATUSES, true)) {
                $negate
                    ? $query->where('linkrobins_support_tickets.status', '!=', $value)
                    : $query->where('linkrobins_support_tickets.status', $value);
            } elseif ($key === 'assigned' && is_string($value)) {
                $col = 'linkrobins_support_tickets.assigned_staff_id';
                if ($value === 'me') {
                    $negate
                        ? $query->where(fn ($q) => $q->where($col, '!=', (int) $actor->id)->orWhereNull($col))
                        : $query->where($col, (int) $actor->id);
                } elseif ($value === 'none' || $value === 'unassigned') {
                    $negate ? $query->whereNotNull($col) : $query->whereNull($col);
                } elseif ($value === 'assigned') {
                    $negate ? $query->whereNull($col) : $query->whereNotNull($col);
                }
            } elseif ($key === 'categoryId' && $value !== null && $value !== '') {
                $negate
                    ? $query->where('linkrobins_support_tickets.category_id', '!=', (int) $value)
                    : $query->where('linkrobins_support_tickets.category_id', (int) $value);
            } elseif ($key === 'category' && is_string($value) && trim($value) !== '') {
                $cat = trim($value);
                if (ctype_digit($cat)) {
                    $negate
                        ? $query->where('linkrobins_support_tickets.category_id', '!=', (int) $cat)
                        : $query->where('linkrobins_support_tickets.category_id', (int) $cat);
                } else {
                    $negate
                        ? $query->whereDoesntHave('category', fn ($q) => $q->where('slug', $cat))
                        : $query->whereHas('category', fn ($q) => $q->where('slug', $cat));
                }
            } elseif ($key === 'ticketType' && is_string($value) && trim($value) !== '') {
                $type = trim($value);
                $negate
                    ? $query->whereDoesntHave('category', fn ($q) => $q->where('ticket_type', $type))
                    : $query->whereHas('category', fn ($q) => $q->where('ticket_type', $type));
            } elseif ($key === 'priority' && $isStaff && is_string($value)) {
                $priority = strtolower(trim($value));
                if (in_array($priority, SupportTicket::ALL_PRIORITIES, true)) {
                    $negate
                        ? $query->where('linkrobins_support_tickets.priority', '!=', $priority)
                        : $query->where('linkrobins_support_tickets.priority', $priority);
                }
            } elseif ($key === 'author' && $isStaff && is_string($value) && trim($value) !== '') {
                $username = trim($value);
                $user = User::query()->where('username', $username)->first();
                if (! $user) {
                    if (! $negate) {
                        $query->whereRaw('1 = 0');
                    }
                } else {
                    $negate
                        ? $query->where('linkrobins_support_tickets.user_id', '!=', (int) $user->id)
                        : $query->where('linkrobins_support_tickets.user_id', (int) $user->id);
                }
            }
        }

        $q = trim((string) Arr::get($filters, 'q', ''));
        if ($q !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($q)).'%';
            $number = ltrim($q, '#');
            $grammar = $query->getQuery()->getGrammar();
            $subject = $grammar->wrap('linkrobins_support_tickets.subject');
            $repliesTable = (new SupportReply())->getTable();
            $content = $grammar->wrap($repliesTable.'.content');

            $query->where(function (Builder $sub) use ($like, $isStaff, $number, $subject, $repliesTable, $content) {
                $sub->whereRaw("LOWER($subject) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereExists(function ($exists) use ($like, $isStaff, $repliesTable, $content) {
                        $exists->selectRaw('1')
                            ->from($repliesTable)
                            ->whereColumn($repliesTable.'.ticket_id', 'linkrobins_support_tickets.id')
                            ->whereRaw("LOWER($content) LIKE ? ESCAPE '!'", [$like]);

                        if (! $isStaff) {
                            $exists->where($repliesTable.'.is_internal_note', false)
                                ->whereNull($repliesTable.'.deleted_at');
                        }
                    });

                if (ctype_digit($number)) {
                    $sub->orWhere('linkrobins_support_tickets.id', (int) $number);
                }
            });
        }
    }

    protected function applySort(Builder $query, ServerRequestInterface $request): void
    {
        $rawSort = (string) Arr::get($request->getQueryParams(), 'sort', '');
        if ($rawSort === 'latest') {
            $query->orderBy('linkrobins_support_tickets.last_reply_at', 'desc');
            return;
        }
        if ($rawSort === 'newest') {
            $query->orderBy('linkrobins_support_tickets.created_at', 'desc');
            return;
        }
        if ($rawSort === 'oldest') {
            $query->orderBy('linkrobins_support_tickets.created_at', 'asc');
            return;
        }

        $sort = $this->extractSort($request);
        if ($sort) {
            foreach ($sort as $field => $order) {
                if ($field === 'lastReplyAt') {
                    $query->orderBy('linkrobins_support_tickets.last_reply_at', $order);
                } elseif ($field === 'createdAt') {
                    $query->orderBy('linkrobins_support_tickets.created_at', $order);
                }
            }
            return;
        }

        $query->orderBy('linkrobins_support_tickets.last_reply_at', 'desc');
    }
}
