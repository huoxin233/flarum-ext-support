<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportReplySerializer;
use LinkRobins\Support\SupportReply;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ShowReplyController extends AbstractShowController
{
    public $serializer = SupportReplySerializer::class;

    /** @var list<string> */
    public $include = ['user'];

    /** @var list<string> */
    public $optionalInclude = ['editedBy', 'ticket'];

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $query = SupportReply::query()->select('linkrobins_support_replies.*');
        ListRepliesController::applyVisibility($query, $actor);

        $reply = $query->findOrFail($id);
        $this->loadRelations(new Collection([$reply]), $this->extractInclude($request), $request);

        return $reply;
    }
}
