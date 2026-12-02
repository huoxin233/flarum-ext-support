<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportSavedReplySerializer;
use LinkRobins\Support\SupportSavedReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class UpdateSavedReplyController extends AbstractShowController
{
    public $serializer = SupportSavedReplySerializer::class;

    public function __construct(
        protected SavedReplyPayloadHandler $handler,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();
        $actor->assertCan('manageSavedReplies');

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $savedReply = SupportSavedReply::query()->findOrFail($id);

        return $this->handler->applyAndSave($savedReply, (array) $request->getParsedBody(), false);
    }
}
