<?php

namespace EzAi\Laravel;

use InvalidArgumentException;

/**
 * Your answer to EZ AI's usage check (see EzAi::checkUsageUsing()): does this account's plan on your platform still allow chats?
 * $remaining is the chats left in that plan.
 *
 *     return EzAiUsage::allow(remaining: 23);
 *     return EzAiUsage::deny("আপনার চ্যাট শেষ। Settings থেকে চ্যাট প্যাক কিনুন।\nYour chats are used up. Buy a chat pack in Settings.", remaining: 0);
 */
final class EzAiUsage
{
    private function __construct(
        public readonly bool $allowed,
        public readonly ?int $remaining = null,
        public readonly ?string $message = null,
    ) {
    }

    /** The AI answers. $remaining (chats left after this one) is optional. */
    public static function allow(?int $remaining = null): self
    {
        return new self(true, $remaining);
    }

    /**
     * The AI does not run; the user sees $message exactly as written, line breaks included (say how to get more chats).
     * $remaining is optional (left out of the answer when null).
     */
    public static function deny(string $message, ?int $remaining = null): self
    {
        if (trim($message) === '') {
            throw new InvalidArgumentException('EzAiUsage::deny() needs the message the user should see.');
        }

        return new self(false, $remaining, $message);
    }

    public function toArray(): array
    {
        if ($this->allowed) {
            return array_filter(['allowed' => true, 'remaining' => $this->remaining], fn ($v) => $v !== null);
        }

        return array_filter(['allowed' => false, 'remaining' => $this->remaining, 'message' => $this->message], fn ($v) => $v !== null);
    }
}
