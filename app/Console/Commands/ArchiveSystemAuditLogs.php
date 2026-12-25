<?php

namespace App\Console\Commands;

use App\Models\SystemAuditLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

#[Signature('app:archive-system-audit-logs')]
#[Description('Archive runtime and system audit logs older than 90 days.')]
class ArchiveSystemAuditLogs extends Command
{
    private const RETENTION_DAYS = 90;

    private const CHUNK_SIZE = 500;

    public function handle(): int
    {
        $cutoff = now()->subDays(self::RETENTION_DAYS);
        $archivedDatabaseRows = $this->archiveDatabaseRows($cutoff->toDateTimeString());
        $archivedActivityRows = $this->archiveActivityRows($cutoff->toDateTimeString());
        $archivedRuntimeFiles = $this->archiveRuntimeFiles($cutoff->toDateString());

        $this->info("Archived {$archivedDatabaseRows} audit rows, {$archivedActivityRows} activity rows, and {$archivedRuntimeFiles} runtime files.");

        return self::SUCCESS;
    }

    private function archiveDatabaseRows(string $cutoff): int
    {
        $archived = 0;

        while (true) {
            $records = SystemAuditLog::query()
                ->where('occurred_at', '<', $cutoff)
                ->orderBy('id')
                ->limit(self::CHUNK_SIZE)
                ->get();

            if ($records->isEmpty()) {
                break;
            }

            $content = $records
                ->map(fn (SystemAuditLog $record): string => json_encode(
                    $record->toArray(),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ))
                ->implode("\n")."\n";
            $firstId = $records->first()->getKey();
            $lastId = $records->last()->getKey();
            $date = $records->first()->occurred_at->format('Y-m-d');
            $archivePath = $this->archivePath('audit', $date, "{$firstId}-{$lastId}.jsonl.gz");

            $this->writeVerifiedArchive($archivePath, $content);

            SystemAuditLog::query()->whereKey($records->modelKeys())->delete();
            $archived += $records->count();
        }

        return $archived;
    }

    private function archiveActivityRows(string $cutoff): int
    {
        $archived = 0;

        foreach (['log_data_tiket_perbaikan', 'log_data_pengajuan_barang'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            while (true) {
                $records = DB::table($table)
                    ->where('created_at', '<', $cutoff)
                    ->orderBy('id')
                    ->limit(self::CHUNK_SIZE)
                    ->get();

                if ($records->isEmpty()) {
                    break;
                }

                $content = $records
                    ->map(fn (object $record): string => json_encode(
                        (array) $record,
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                    ))
                    ->implode("\n")."\n";
                $firstId = $records->first()->id;
                $lastId = $records->last()->id;
                $date = substr((string) $records->first()->created_at, 0, 10);
                $archivePath = $this->archivePath('data', $date, "{$table}-{$firstId}-{$lastId}.jsonl.gz");

                $this->writeVerifiedArchive($archivePath, $content);

                DB::table($table)->whereIn('id', $records->pluck('id'))->delete();
                $archived += $records->count();
            }
        }

        return $archived;
    }

    private function archiveRuntimeFiles(string $cutoffDate): int
    {
        $logDirectory = storage_path('logs');
        $archived = 0;

        foreach (glob($logDirectory.DIRECTORY_SEPARATOR.'laravel-*.log') ?: [] as $logPath) {
            if (preg_match('/laravel-(\d{4}-\d{2}-\d{2})\.log$/', basename($logPath), $matches) !== 1) {
                continue;
            }

            $logDate = $matches[1];

            if ($logDate >= $cutoffDate || ! is_file($logPath) || ! is_readable($logPath)) {
                continue;
            }

            $content = file_get_contents($logPath);

            if ($content === false) {
                throw new RuntimeException("Unable to read runtime log {$logDate} for archival.");
            }

            $archivePath = $this->archivePath('runtime', $logDate, 'laravel.log.gz');
            $this->writeVerifiedArchive($archivePath, $content);
            File::delete($logPath);
            $archived++;
        }

        $legacyPath = $logDirectory.DIRECTORY_SEPARATOR.'laravel.log';
        $activeChannels = $this->activeLogChannels();

        if (
            ! in_array('single', $activeChannels, true)
            && is_file($legacyPath)
            && is_readable($legacyPath)
            && date('Y-m-d', filemtime($legacyPath)) < $cutoffDate
        ) {
            $content = file_get_contents($legacyPath);

            if ($content === false) {
                throw new RuntimeException('Unable to read the legacy single runtime log for archival.');
            }

            $logDate = date('Y-m-d', filemtime($legacyPath));
            $archivePath = $this->archivePath('runtime', $logDate, 'laravel-legacy.log.gz');
            $this->writeVerifiedArchive($archivePath, $content);
            File::delete($legacyPath);
            $archived++;
        }

        return $archived;
    }

    /**
     * @return array<int, string>
     */
    private function activeLogChannels(): array
    {
        $defaultChannel = (string) config('logging.default');
        $channel = config('logging.channels.'.$defaultChannel, []);

        return ($channel['driver'] ?? null) === 'stack'
            ? ($channel['channels'] ?? [])
            : [$defaultChannel];
    }

    private function archivePath(string $category, string $date, string $filename): string
    {
        $directory = storage_path('app/private/log-archives/'.Str::before($date, '-').'/'.substr($date, 5, 2).'/'.$category);
        File::ensureDirectoryExists($directory);

        return $directory.DIRECTORY_SEPARATOR.$date.'-'.$filename;
    }

    private function writeVerifiedArchive(string $archivePath, string $content): void
    {
        $compressed = gzencode($content, 9);

        if ($compressed === false) {
            throw new RuntimeException('Unable to compress a log archive chunk.');
        }

        if (is_file($archivePath)) {
            $existingContent = gzdecode((string) file_get_contents($archivePath));

            if ($existingContent !== $content) {
                throw new RuntimeException('An archive with the same range exists but has different content.');
            }

            return;
        }

        $temporaryPath = $archivePath.'.'.Str::uuid().'.tmp';

        try {
            if (file_put_contents($temporaryPath, $compressed, LOCK_EX) === false) {
                throw new RuntimeException('Unable to write a temporary log archive.');
            }

            $verifiedContent = gzdecode((string) file_get_contents($temporaryPath));

            if ($verifiedContent !== $content) {
                throw new RuntimeException('The temporary log archive failed verification.');
            }

            if (! rename($temporaryPath, $archivePath)) {
                throw new RuntimeException('Unable to move the verified log archive into place.');
            }
        } finally {
            if (is_file($temporaryPath)) {
                File::delete($temporaryPath);
            }
        }
    }
}
