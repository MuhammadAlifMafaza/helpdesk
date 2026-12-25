<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\SystemAuditRecorder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Database\Eloquent\Model;

class RecordSecurityAuditEvents
{
    public function __construct(private SystemAuditRecorder $recorder) {}

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof Login => $this->recordAuthenticatedEvent(
                $event->user,
                'login_succeeded',
                'Login berhasil.',
                ['guard' => $event->guard]
            ),
            $event instanceof Failed => $this->recordFailedLogin($event),
            $event instanceof Logout => $this->recordAuthenticatedEvent(
                $event->user,
                'logout',
                'Logout berhasil.',
                ['guard' => $event->guard]
            ),
            $event instanceof PasswordReset => $this->recordAuthenticatedEvent(
                $event->user,
                'password_reset',
                'Kata sandi berhasil direset.'
            ),
            $event instanceof PasswordResetLinkSent => $this->recordAuthenticatedEvent(
                $event->user,
                'password_reset_link_sent',
                'Tautan reset kata sandi dikirim.'
            ),
            $event instanceof Lockout => $this->recorder->record(
                category: 'security',
                event: 'login_lockout',
                summary: 'Percobaan login dibatasi karena terlalu banyak kegagalan.',
                metadata: ['guard' => 'web']
            ),
            default => null,
        };
    }

    private function recordFailedLogin(Failed $event): void
    {
        $identifier = $event->credentials['identifier']
            ?? $event->credentials['email']
            ?? $event->credentials['login_id']
            ?? null;

        $this->recorder->record(
            category: 'security',
            event: 'login_failed',
            summary: 'Login gagal.',
            subject: $event->user instanceof Model ? $event->user : null,
            metadata: [
                'guard' => $event->guard,
                'login_identifier_hint' => $this->recorder->maskIdentifier(is_string($identifier) ? $identifier : null),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordAuthenticatedEvent(
        mixed $notifiable,
        string $event,
        string $summary,
        array $metadata = [],
    ): void {
        $this->recorder->record(
            category: 'security',
            event: $event,
            summary: $summary,
            subject: $notifiable instanceof Model ? $notifiable : null,
            metadata: $metadata,
            actor: $notifiable instanceof User ? $notifiable : null,
        );
    }
}
