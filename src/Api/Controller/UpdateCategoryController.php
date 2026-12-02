<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportCategorySerializer;
use LinkRobins\Support\SupportCategory;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class UpdateCategoryController extends AbstractShowController
{
    public $serializer = SupportCategorySerializer::class;

    /** @var list<string> */
    public $optionalInclude = ['defaultAssignee', 'defaultAssignedGroup'];

    public function __construct(
        protected CategoryPayloadHandler $handler,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();
        $actor->assertCan('manageCategories');

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $category = SupportCategory::query()->findOrFail($id);

        $category = $this->handler->applyAndSave($category, (array) $request->getParsedBody(), $actor);
        $this->loadRelations(new Collection([$category]), $this->extractInclude($request), $request);

        return $category;
    }
}
