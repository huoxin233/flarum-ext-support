<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractCreateController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportReplySerializer;
use LinkRobins\Support\SupportReplyCreator;
use LinkRobins\Support\SupportTicket;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobscure\JsonApi\Document;
use LinkRobins\Support\Exception\SupportApiException;

class CreateReplyController extends AbstractCreateController
{
    public $serializer = SupportReplySerializer::class;

    /** @var list<string> */
    public $include = ['user'];

    /** @var list<string> */
    public $optionalInclude = ['editedBy', 'ticket'];

    public function __construct(
        protected SupportReplyCreator $replyCreator,
        protected TranslatorInterface $translator,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $body = (array) $request->getParsedBody();
        $attributes = (array) Arr::get($body, 'data.attributes', []);

        $ticketId = Arr::get($body, 'data.relationships.ticket.data.id');
        if (! is_numeric($ticketId)) {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.ticket_required'));
        }

        $ticket = SupportTicket::query()->find((int) $ticketId);
        if (! $ticket) {
            throw new SupportApiException($this->translator->trans('linkrobins-support.api.ticket_not_found'));
        }

        $rawContent = Arr::get($attributes, 'content');
        $isInternal = (bool) Arr::get($attributes, 'isInternalNote', false);

        $reply = $this->replyCreator->create(
            $actor,
            $ticket,
            is_string($rawContent) ? $rawContent : null,
            $isInternal
        );

        $this->loadRelations(new Collection([$reply]), $this->extractInclude($request), $request);

        return $reply;
    }
}
