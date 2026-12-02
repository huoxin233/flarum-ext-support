<?php

namespace LinkRobins\Support\Api\Controller;

use Flarum\Api\Controller\AbstractDeleteController;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use LinkRobins\Support\SupportTicket;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use LinkRobins\Support\Exception\SupportApiException;

class DeleteTicketController extends AbstractDeleteController
{
    public function __construct(
        protected TranslatorInterface $translator,
    ) {
    }

    protected function delete(ServerRequestInterface $request): void
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $ticket = SupportTicket::withTrashed()->findOrFail($id);

        $actor->assertCan('delete', $ticket);

        if ($ticket->deleted_at === null) {
            throw new SupportApiException(
                $this->translator->trans('linkrobins-support.api.ticket_soft_delete_first')
            );
        }

        $ticket->forceDelete();
    }
}
