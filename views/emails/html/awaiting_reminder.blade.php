<!DOCTYPE html>
<html>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #333; line-height: 1.5; margin: 0; padding: 20px;">
    <p>{{ $translator->trans('linkrobins-support.email.awaiting_reminder_body') }}</p>
    <p><strong>{{ $blueprint->ticket->subject }}</strong></p>
    <p><a href="{{ $url->to('forum')->base() . '/support/' . $blueprint->ticket->id }}">{{ $translator->trans('linkrobins-support.email.view_ticket') }}</a></p>
</body>
</html>
