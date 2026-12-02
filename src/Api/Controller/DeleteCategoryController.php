<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractDeleteController;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use LinkRobins\Support\SupportCategory;
use Psr\Http\Message\ServerRequestInterface;

class DeleteCategoryController extends AbstractDeleteController
{
    protected function delete(ServerRequestInterface $request): void
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();
        $actor->assertCan('manageCategories');

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $category = SupportCategory::query()->findOrFail($id);

        $category->delete();
    }
}
