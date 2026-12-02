<!DOCTYPE html>
<html>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #333; line-height: 1.5; margin: 0; padding: 20px;">
    <p>{{ $translator->trans((int) $blueprint->reply->ticket?->user_id === (int) $user->id ? 'linkrobins-support.email.new_reply_body' : 'linkrobins-support.email.new_reply_body_other', ['name' => $blueprint->getFromUser()?->display_name ?? $translator->trans('linkrobins-support.email.from_support')]) }}</p>
    <p><strong>{{ $blueprint->reply->ticket?->subject }}</strong></p>
    @if($blueprint->reply->ticket)
        <p><a href="{{ $url->to('forum')->base() . '/support/' . $blueprint->reply->ticket->id }}">{{ $translator->trans('linkrobins-support.email.view_ticket') }}</a></p>
    @endif
    <hr style="border: 0; border-top: 1px solid #e5e5e5; margin: 16px 0;" />
    <div>{!! $blueprint->reply->formatContent() !!}</div>
</body>
</html>
