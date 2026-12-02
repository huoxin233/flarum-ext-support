<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractCreateController;
use Flarum\Http\RequestUtil;
use LinkRobins\Support\Api\Serializer\SupportSavedReplySerializer;
use LinkRobins\Support\SupportSavedReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class CreateSavedReplyController extends AbstractCreateController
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

        return $this->handler->applyAndSave(new SupportSavedReply(), (array) $request->getParsedBody(), true);
    }
}
