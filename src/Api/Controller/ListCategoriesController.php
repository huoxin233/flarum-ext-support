<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractListController;
use Flarum\Http\UrlGenerator;
use LinkRobins\Support\Api\Serializer\SupportCategorySerializer;
use LinkRobins\Support\SupportCategory;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListCategoriesController extends AbstractListController
{
    public $serializer = SupportCategorySerializer::class;

    /** @var list<string> */
    public $include = ['defaultAssignee', 'defaultAssignedGroup'];

    /** @var list<string> */
    public $sortFields = ['position', 'createdAt'];

    /** @var array<string, string> */
    public $sort = ['position' => 'asc'];

    public $limit = 50;

    public $maxLimit = 100;

    public function __construct(
        protected UrlGenerator $url,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);
        $include = $this->extractInclude($request);

        $query = SupportCategory::query()
            ->withCount('tickets')
            ->orderBy('position')
            ->orderBy('id');

        $categories = $query->skip($offset)->take($limit + 1)->get();
        $hasMore = $categories->count() > $limit;
        if ($hasMore) {
            $categories->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('linkrobins-support-categories.index'),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMore ? null : 0
        );

        $this->loadRelations($categories, $include, $request);

        return $categories;
    }
}
