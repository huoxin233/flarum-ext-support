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
use LinkRobins\Support\Api\Serializer\SupportReplySerializer;
use LinkRobins\Support\SupportReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListRepliesController extends AbstractListController
{
    public $serializer = SupportReplySerializer::class;

    /** @var list<string> */
    public $include = ['user'];

    /** @var list<string> */
    public $optionalInclude = ['editedBy', 'ticket'];

    /** @var list<string> */
    public $sortFields = ['createdAt'];

    /** @var array<string, string> */
    public $sort = ['createdAt' => 'asc'];

    public $limit = 50;

    public $maxLimit = 200;

    public function __construct(
        protected UrlGenerator $url,
    ) {
    }

    /**
     * @param Builder<SupportReply> $query
     */
    public static function applyVisibility(Builder $query, User $actor): void
    {
        if ($actor->isGuest()) {
            $query->whereRaw('1 = 0');
            return;
        }

        if (SupportAbilities::isStaff($actor)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
            return;
        }

        $query->whereHas('ticket', function ($q) use ($actor) {
            $q->where('user_id', (int) $actor->id);
        })->where('is_internal_note', false);
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $filters = $this->extractFilter($request);
        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);
        $include = $this->extractInclude($request);

        $query = SupportReply::query()->select('linkrobins_support_replies.*');
        static::applyVisibility($query, $actor);

        $ticketId = Arr::get($filters, 'ticketId');
        if ($ticketId !== null && $ticketId !== '') {
            $query->where('linkrobins_support_replies.ticket_id', (int) $ticketId);
        }

        $sort = $this->extractSort($request);
        if ($sort) {
            foreach ($sort as $field => $order) {
                if ($field === 'createdAt') {
                    $query->orderBy('linkrobins_support_replies.created_at', $order);
                }
            }
        } else {
            $query->orderBy('linkrobins_support_replies.created_at', 'asc');
        }

        $replies = $query->skip($offset)->take($limit + 1)->get();
        $hasMore = $replies->count() > $limit;
        if ($hasMore) {
            $replies->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('linkrobins-support-replies.index'),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMore ? null : 0
        );

        $this->loadRelations($replies, $include, $request);

        return $replies;
    }
}
