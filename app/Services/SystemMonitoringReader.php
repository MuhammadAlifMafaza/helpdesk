<?php

namespace App\Services;

use App\Models\Modules\Pengajuan\Models\LogPengajuan;
use App\Models\Modules\Perbaikan\Models\LogPerbaikan;
use App\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SystemMonitoringReader
{
    private const MAX_ENTRIES_PER_SOURCE = 500;

    public function __construct(private SystemLogReader $runtimeLogReader) {}

    /**
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    public function entries(string $category): array
    {
        if (in_array($category, ['security', 'data'], true) && ! Schema::hasTable('system_audit_logs')) {
            return [];
        }

        if ($category === 'notifications' && ! Schema::hasTable('notifications')) {
            return [];
        }

        $entries = match ($category) {
            'runtime' => $this->runtimeEntries(),
            'security' => $this->auditEntries('security'),
            'notifications' => $this->notificationEntries(),
            'data' => $this->dataEntries(),
            default => [],
        };

        usort($entries, fn (array $left, array $right): int => strcmp($right['timestamp'], $left['timestamp']));

        return array_slice($entries, 0, self::MAX_ENTRIES_PER_SOURCE);
    }

    /**
     * @return array{state: string, message: string}
     */
    public function sourceStatus(string $category): array
    {
        if ($category === 'runtime') {
            return $this->runtimeLogReader->sourceStatus();
        }

        if (in_array($category, ['security', 'data'], true) && ! Schema::hasTable('system_audit_logs')) {
            return ['state' => 'unavailable', 'message' => 'Tabel audit belum tersedia. Jalankan migrasi database.'];
        }

        if ($category === 'notifications' && ! Schema::hasTable('notifications')) {
            return ['state' => 'unavailable', 'message' => 'Tabel notifikasi belum tersedia.'];
        }

        return ['state' => 'available', 'message' => 'Sumber data siap dibaca.'];
    }

    /**
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    private function runtimeEntries(): array
    {
        return array_map(fn (array $entry): array => [
            ...$entry,
            'source' => 'Runtime Laravel',
            'event' => $entry['level'],
            'metadata' => [],
            'actor' => null,
        ], $this->runtimeLogReader->entries());
    }

    /**
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    private function auditEntries(string $category): array
    {
        return SystemAuditLog::query()
            ->category($category)
            ->orderByDesc('occurred_at')
            ->limit(self::MAX_ENTRIES_PER_SOURCE)
            ->get()
            ->map(fn (SystemAuditLog $entry): array => [
                'timestamp' => $entry->occurred_at->format('Y-m-d H:i:s'),
                'level' => $this->auditLevel($entry->event),
                'message' => $entry->summary,
                'source' => $category === 'security' ? 'Keamanan' : 'Audit data',
                'event' => $entry->event,
                'metadata' => array_filter([
                    'subjek' => $entry->subject_type,
                    'id_subjek' => $entry->subject_id,
                    'ip' => $entry->ip_address,
                    'user_agent' => $entry->user_agent,
                    ...($entry->metadata ?? []),
                ], fn (mixed $value): bool => $value !== null && $value !== ''),
                'actor' => $entry->actor_name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    private function notificationEntries(): array
    {
        if (! Schema::hasTable('notifications')) {
            return [];
        }

        $entries = DB::table('notifications')
            ->orderByDesc('created_at')
            ->limit(self::MAX_ENTRIES_PER_SOURCE)
            ->get()
            ->map(function (object $notification): array {
                $payload = json_decode($notification->data, true);
                $payload = is_array($payload) ? $payload : [];
                $title = $payload['title'] ?? class_basename($notification->type);

                return [
                    'timestamp' => (string) $notification->created_at,
                    'level' => $notification->read_at === null ? 'UNREAD' : 'READ',
                    'message' => Str::limit(strip_tags((string) $title), 500, ''),
                    'source' => 'Notifikasi',
                    'event' => 'notification_'.($notification->read_at === null ? 'unread' : 'read'),
                    'metadata' => [
                        'type' => $notification->type,
                        'recipient_type' => class_basename($notification->notifiable_type),
                        'recipient_id' => $notification->notifiable_id,
                        'read_at' => $notification->read_at,
                    ],
                    'actor' => null,
                ];
            })
            ->all();

        if (Schema::hasTable('failed_jobs')) {
            $failedNotifications = DB::table('failed_jobs')
                ->where('payload', 'like', '%HelpdeskNotification%')
                ->orderByDesc('failed_at')
                ->limit(self::MAX_ENTRIES_PER_SOURCE)
                ->get()
                ->map(fn (object $failedJob): array => [
                    'timestamp' => (string) $failedJob->failed_at,
                    'level' => 'FAILED',
                    'message' => $this->safeFailureSummary((string) $failedJob->exception),
                    'source' => 'Notifikasi',
                    'event' => 'notification_delivery_failed',
                    'metadata' => ['queue' => $failedJob->queue],
                    'actor' => null,
                ])
                ->all();

            array_push($entries, ...$failedNotifications);
        }

        return $entries;
    }

    /**
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    private function dataEntries(): array
    {
        $entries = Schema::hasTable('system_audit_logs') ? $this->auditEntries('data') : [];

        if (Schema::hasTable('log_data_tiket_perbaikan')) {
            $ticketEntries = LogPerbaikan::query()
                ->with(['user', 'tiket'])
                ->latest('created_at')
                ->limit(self::MAX_ENTRIES_PER_SOURCE)
                ->get()
                ->map(fn (LogPerbaikan $log): array => [
                    'timestamp' => $log->created_at?->format('Y-m-d H:i:s') ?? '',
                    'level' => 'ACTIVITY',
                    'message' => Str::limit((string) $log->keterangan, 500, ''),
                    'source' => 'Timeline Perbaikan',
                    'event' => (string) $log->kategori_log,
                    'metadata' => array_filter([
                        'kode_tiket' => $log->tiket?->kode_tiket,
                        'data_lama' => $log->data_lama,
                        'data_baru' => $log->data_baru,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''),
                    'actor' => $log->user?->name,
                ])
                ->all();

            array_push($entries, ...$ticketEntries);
        }

        if (Schema::hasTable('log_data_pengajuan_barang')) {
            $requestEntries = LogPengajuan::query()
                ->with(['user', 'pengajuan'])
                ->latest('created_at')
                ->limit(self::MAX_ENTRIES_PER_SOURCE)
                ->get()
                ->map(fn (LogPengajuan $log): array => [
                    'timestamp' => $log->created_at?->format('Y-m-d H:i:s') ?? '',
                    'level' => 'ACTIVITY',
                    'message' => Str::limit((string) $log->keterangan, 500, ''),
                    'source' => 'Timeline Pengajuan',
                    'event' => (string) $log->kategori_log,
                    'metadata' => array_filter([
                        'kode_pengajuan' => $log->pengajuan?->kode_pengajuan,
                        'data_lama' => $log->data_lama,
                        'data_baru' => $log->data_baru,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''),
                    'actor' => $log->user?->name,
                ])
                ->all();

            array_push($entries, ...$requestEntries);
        }

        return $entries;
    }

    private function auditLevel(string $event): string
    {
        return match ($event) {
            'login_failed', 'login_lockout', 'authorization_denied' => 'WARNING',
            default => 'INFO',
        };
    }

    private function safeFailureSummary(string $exception): string
    {
        $summary = Str::before(trim($exception), "\n");
        $summary = preg_replace(
            '/((?:password|passwd|token|secret|api[_-]?key|authorization)\s*[=:]\s*)([^\s,;]+)/i',
            '$1[REDACTED]',
            $summary
        ) ?? $summary;

        return Str::limit($summary, 500, '');
    }
}
