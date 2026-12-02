<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractListController;
use Flarum\Http\RequestUtil;
use Flarum\Http\UrlGenerator;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Api\Serializer\SupportSavedReplySerializer;
use LinkRobins\Support\SupportSavedReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListSavedRepliesController extends AbstractListController
{
    public $serializer = SupportSavedReplySerializer::class;

    public $limit = 100;

    public $maxLimit = 200;

    public function __construct(
        protected UrlGenerator $url,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        if (! SupportAbilities::isStaff($actor)) {
            return collect();
        }

        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);

        $replies = SupportSavedReply::query()
            ->orderByRaw('CASE WHEN position IS NULL THEN 1 ELSE 0 END')
            ->orderBy('position')
            ->orderBy('title')
            ->skip($offset)
            ->take($limit + 1)
            ->get();

        $hasMore = $replies->count() > $limit;
        if ($hasMore) {
            $replies->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('linkrobins-support-saved-replies.index'),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMore ? null : 0
        );

        return $replies;
    }
}
