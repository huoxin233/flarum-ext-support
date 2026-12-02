<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use LinkRobins\Support\Access\SupportAbilities;
use LinkRobins\Support\Api\Serializer\SupportSavedReplySerializer;
use LinkRobins\Support\SupportSavedReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ShowSavedReplyController extends AbstractShowController
{
    public $serializer = SupportSavedReplySerializer::class;

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        if (! SupportAbilities::isStaff($actor)) {
            throw (new ModelNotFoundException())->setModel(SupportSavedReply::class, [$id]);
        }

        return SupportSavedReply::query()->findOrFail($id);
    }
}
