<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportTicketSerializer;
use LinkRobins\Support\SupportTicket;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ShowTicketController extends AbstractShowController
{
    public $serializer = SupportTicketSerializer::class;

    /** @var list<string> */
    public $include = ['user', 'category', 'assignedStaff'];

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');

        $query = SupportTicket::query()->select('linkrobins_support_tickets.*');
        $query->with(['category' => fn ($q) => $q->withCount('tickets')]);
        ListTicketsController::applyVisibilityAndCounts($query, $actor);

        $ticket = $query->findOrFail($id);
        $this->loadRelations(new Collection([$ticket]), $this->extractInclude($request), $request);

        return $ticket;
    }
}
