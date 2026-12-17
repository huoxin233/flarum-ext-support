<?php

namespace LinkRobins\Support\TicketType;

use Flarum\User\User;
use LinkRobins\Support\RateLimiter;
use LinkRobins\Support\SupportCategory;
use LinkRobins\Support\SupportTicket;
use LinkRobins\Support\UserState;

abstract class AbstractTicketType implements TicketTypeInterface
{
    public function id(): string
    {
        $const = static::class.'::ID';

        return defined($const) ? (string) constant($const) : '';
    }


    public function canCreate(User $actor, SupportCategory $category): bool
    {
        return ! UserState::isSuspended($actor);
    }

    public function canReopen(SupportTicket $ticket, User $actor): bool
    {
        return true;
    }

    public function canConfirmSolved(SupportTicket $ticket, User $actor): bool
    {
        return true;
    }

    public function initialDecision(SupportTicket $ticket): ?string
    {
        return null;
    }

    public function allowedDecisions(): array
    {
        return [];
    }

    public function isAppeal(): bool
    {
        return false;
    }

    public function requiresMessage(): bool
    {
        return true;
    }

    /**
     * @return array{ok: bool, reason?: string, message?: string, meta?: array<string, mixed>}|null
     */
    public function checkRateLimit(User $actor, SupportCategory $category, RateLimiter $limiter): ?array
    {
        return null;
    }

    public function onCreating(SupportTicket $ticket, array $data, User $actor): void
    {
    }

    public function onCreated(SupportTicket $ticket, array $data, User $actor): void
    {
    }

    public function onDeciding(SupportTicket $ticket, ?string $newDecision, ?string $oldDecision, User $actor): void
    {
    }

    public function onDecided(SupportTicket $ticket, string $newDecision, ?string $oldDecision, ?User $actor): void
    {
    }

    public function onStatusChanged(SupportTicket $ticket, string $newStatus, ?string $oldStatus, ?User $actor): void
    {
    }
}
