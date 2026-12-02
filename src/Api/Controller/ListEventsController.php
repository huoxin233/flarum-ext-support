<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractListController;
use Flarum\Http\RequestUtil;
use Flarum\Http\UrlGenerator;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Api\Serializer\SupportEventSerializer;
use LinkRobins\Support\SupportEvent;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListEventsController extends AbstractListController
{
    public $serializer = SupportEventSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'fromUser', 'toUser'];

    /** @var list<string> */
    public $optionalInclude = ['ticket'];

    /** @var list<string> */
    public $sortFields = ['createdAt'];

    /** @var array<string, string> */
    public $sort = ['createdAt' => 'asc'];

    public $limit = 200;

    public $maxLimit = 200;

    public function __construct(
        protected UrlGenerator $url,
    ) {
    }

    public static function applyVisibility(Builder $query, User $actor): void
    {
        if ($actor->isGuest()) {
            $query->whereRaw('1 = 0');
            return;
        }

        if (SupportAbilities::isStaff($actor)) {
            return;
        }

        $query->where('linkrobins_support_events.type', SupportEvent::TYPE_STATUS)
            ->whereHas('ticket', function ($q) use ($actor) {
                $q->where('user_id', (int) $actor->id);
            });
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $filters = $this->extractFilter($request);
        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);
        $include = $this->extractInclude($request);

        $query = SupportEvent::query()->select('linkrobins_support_events.*');
        static::applyVisibility($query, $actor);

        $ticketId = Arr::get($filters, 'ticketId');
        if ($ticketId !== null && $ticketId !== '') {
            $query->where('linkrobins_support_events.ticket_id', (int) $ticketId);
        }

        $sort = $this->extractSort($request);
        if ($sort) {
            foreach ($sort as $field => $order) {
                if ($field === 'createdAt') {
                    $query->orderBy('linkrobins_support_events.created_at', $order);
                }
            }
        } else {
            $query->orderBy('linkrobins_support_events.created_at', 'asc');
        }

        $events = $query->skip($offset)->take($limit + 1)->get();
        $hasMore = $events->count() > $limit;
        if ($hasMore) {
            $events->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('linkrobins-support-events.index'),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMore ? null : 0
        );

        $this->loadRelations($events, $include, $request);

        return $events;
    }
}
