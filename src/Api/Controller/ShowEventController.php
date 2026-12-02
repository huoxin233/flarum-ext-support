<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportEventSerializer;
use LinkRobins\Support\SupportEvent;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ShowEventController extends AbstractShowController
{
    public $serializer = SupportEventSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'fromUser', 'toUser'];

    /** @var list<string> */
    public $optionalInclude = ['ticket'];

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $query = SupportEvent::query()->select('linkrobins_support_events.*');
        ListEventsController::applyVisibility($query, $actor);

        $event = $query->findOrFail($id);
        $this->loadRelations(new Collection([$event]), $this->extractInclude($request), $request);

        return $event;
    }
}
