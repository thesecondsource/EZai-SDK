<?php

namespace EzAi\Laravel\Tools;

/**
 * An answer the AI should pass on to the user ("nothing found", "only the owner can see that", "that date is not valid").
 * The message is shown to the AI, so write it for the user.
 */
class EzAiToolException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Nothing was found.'): self
    {
        return new self($message, 404);
    }

    public static function forbidden(string $message = 'This user is not allowed to see that.'): self
    {
        return new self($message, 403);
    }

    public static function invalid(string $message): self
    {
        return new self($message, 422);
    }
}
