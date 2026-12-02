<?php

namespace LinkRobins\Support\Exception;

use Flarum\Foundation\ErrorHandling\HandledError;

class SupportApiExceptionHandler
{
    public function handle(SupportApiException $e): HandledError
    {
        $status = $e->getHttpStatus();
        $type = $status === 403 ? 'permission_denied' : 'invalid_parameter';

        return (new HandledError($e, $type, $status))
            ->withDetails([
                ['detail' => $e->getMessage()],
            ]);
    }
}
