<?php

namespace App\Services;

use App\Models\SystemAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SystemAuditRecorder
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $category,
        string $event,
        string $summary,
        ?Model $subject = null,
        array $metadata = [],
        ?User $actor = null,
        bool $captureRequestMetadata = true,
    ): ?SystemAuditLog {
        if (! Schema::hasTable('system_audit_logs')) {
            return null;
        }

        $request = request();
        $actor ??= auth()->user() instanceof User ? auth()->user() : null;

        return SystemAuditLog::query()->create([
            'category' => $category,
            'event' => $event,
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actor?->name,
            'subject_type' => $subject === null ? null : $subject::class,
            'subject_id' => $subject?->getKey(),
            'summary' => Str::limit($summary, 1000, ''),
            'metadata' => $this->sanitizeMetadata($metadata),
            'ip_address' => ! $captureRequestMetadata || app()->runningInConsole() ? null : $request->ip(),
            'user_agent' => ! $captureRequestMetadata || app()->runningInConsole()
                ? null
                : Str::limit((string) $request->userAgent(), 1000, ''),
            'occurred_at' => now(),
        ]);
    }

    public function maskIdentifier(?string $identifier): string
    {
        if (blank($identifier)) {
            return '[kosong]';
        }

        if (str_contains($identifier, '@')) {
            [$local, $domain] = array_pad(explode('@', $identifier, 2), 2, '');

            return Str::substr($local, 0, 1).'***@'.$domain;
        }

        return Str::substr($identifier, 0, 1).'***';
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $sanitized = [];

        foreach ($metadata as $key => $value) {
            $normalizedKey = Str::lower((string) $key);
            $sensitiveKey = preg_match('/password|secret|token|credential|remember|api[_-]?key/i', $normalizedKey) === 1
                || in_array($normalizedKey, ['email', 'login_id', 'nim', 'nidn'], true);

            if ($sensitiveKey) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeMetadata($value);

                continue;
            }

            if ($value instanceof \BackedEnum) {
                $sanitized[$key] = $value->value;

                continue;
            }

            if ($value instanceof \DateTimeInterface) {
                $sanitized[$key] = $value->format(DATE_ATOM);

                continue;
            }

            $sanitized[$key] = is_scalar($value) || $value === null
                ? $value
                : Str::limit((string) json_encode(Arr::wrap($value)), 1000, '');
        }

        return $sanitized;
    }
}
