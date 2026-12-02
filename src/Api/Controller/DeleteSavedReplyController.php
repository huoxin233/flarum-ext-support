<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractDeleteController;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use LinkRobins\Support\SupportSavedReply;
use Psr\Http\Message\ServerRequestInterface;

class DeleteSavedReplyController extends AbstractDeleteController
{
    protected function delete(ServerRequestInterface $request): void
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();
        $actor->assertCan('manageSavedReplies');

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $savedReply = SupportSavedReply::query()->findOrFail($id);

        $savedReply->delete();
    }
}
