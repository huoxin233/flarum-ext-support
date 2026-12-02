<?php

namespace LinkRobins\Support\Api\Controller;

use Carbon\Carbon;
use Flarum\Api\Controller\AbstractShowController;
use Flarum\Http\RequestUtil;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use LinkRobins\Support\Api\Serializer\SupportReplySerializer;
use LinkRobins\Support\SupportReply;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tobscure\JsonApi\Document;
use LinkRobins\Support\Exception\SupportApiException;

class UpdateReplyController extends AbstractShowController
{
    public $serializer = SupportReplySerializer::class;

    /** @var list<string> */
    public $include = ['user'];

    /** @var list<string> */
    public $optionalInclude = ['editedBy', 'ticket'];

    public function __construct(
        protected TranslatorInterface $translator,
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        $id = (int) Arr::get($request->getQueryParams(), 'id');
        $reply = SupportReply::withTrashed()->findOrFail($id);

        $actor->assertCan('update', $reply);

        $attributes = (array) Arr::get($request->getParsedBody(), 'data.attributes', []);

        if (array_key_exists('content', $attributes)) {
            $rawContent = $attributes['content'];
            if (! is_string($rawContent) || trim($rawContent) === '') {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.reply_content_required'));
            }

            $reply->setContentAttribute($rawContent, $actor);
            $parsed = $reply->parsed_content;
            if ($parsed === null || $parsed === '' || trim(strip_tags($parsed)) === '') {
                throw new SupportApiException($this->translator->trans('linkrobins-support.api.reply_content_required'));
            }

            if ($reply->isDirty('content')) {
                $reply->edited_at = Carbon::now();
                $reply->edited_by_user_id = (int) $actor->id;
            }
        }

        if (array_key_exists('isDeleted', $attributes)) {
            $deleted = (bool) $attributes['isDeleted'];
            if ($deleted && $reply->deleted_at === null) {
                $reply->deleted_at = Carbon::now();
            } elseif (! $deleted && $reply->deleted_at !== null) {
                $reply->deleted_at = null;
            }
        }

        $reply->save();
        $this->loadRelations(new Collection([$reply]), $this->extractInclude($request), $request);

        return $reply;
    }
}
