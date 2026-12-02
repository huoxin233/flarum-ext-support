<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportCategorySerializer;
use LinkRobins\Support\SupportCategory;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ShowCategoryController extends AbstractShowController
{
    public $serializer = SupportCategorySerializer::class;

    /** @var list<string> */
    public $include = ['defaultAssignee', 'defaultAssignedGroup'];

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $id = (string) Arr::get($request->getQueryParams(), 'id', '');
        $include = $this->extractInclude($request);

        $query = SupportCategory::query()->withCount('tickets');
        $category = is_numeric($id) ? (clone $query)->find($id) : null;
        if (! $category) {
            $category = $query->where('slug', $id)->first();
        }

        if (! $category) {
            throw (new ModelNotFoundException())->setModel(SupportCategory::class, [$id]);
        }

        $this->loadRelations(new Collection([$category]), $include, $request);

        return $category;
    }
}
