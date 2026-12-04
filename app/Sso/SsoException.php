<?php

namespace App\Sso;

use RuntimeException;

/**
 * A sign-in through a provider that cannot go on. The message is safe to show to the person; the
 * reason is a short code for the audit log.
 */
class SsoException extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason = 'failed')
    {
        parent::__construct($message);
    }

    public static function because(string $reason, string $message): self
    {
        return new self($message, $reason);
    }
}
