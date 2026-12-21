<?php

namespace EzAi\Laravel;

class EzAiException extends \RuntimeException
{
    /** @param string|null $reason EZ AI's own word for the refusal, for example "workspace_suspended"; getCode() is the HTTP status. */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null, public readonly ?string $reason = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
