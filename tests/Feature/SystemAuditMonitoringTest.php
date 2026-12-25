<?php

namespace Tests\Feature;

use App\Models\Modules\Master\Ruangan\Models\MasterRuangan;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Services\SystemMonitoringReader;
use Illuminate\Auth\Events\Failed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SystemAuditMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private ?string $temporaryStoragePath = null;

    protected function tearDown(): void
    {
        if ($this->temporaryStoragePath !== null) {
            File::deleteDirectory($this->temporaryStoragePath);
        }

        parent::tearDown();
    }

    public function test_user_changes_are_audited_with_sensitive_values_redacted(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.user@example.test',
            'password' => 'a-private-password',
        ]);

        $entry = SystemAuditLog::query()
            ->where('category', 'data')
            ->where('event', 'created')
            ->where('subject_type', User::class)
            ->where('subject_id', $user->getKey())
            ->sole();

        $this->assertSame('[REDACTED]', $entry->metadata['new']['email']);
        $this->assertSame('[REDACTED]', $entry->metadata['new']['password']);
        $this->assertStringNotContainsString('a-private-password', json_encode($entry->metadata));
        $this->assertNull($entry->ip_address);
    }

    public function test_master_data_update_records_old_and_new_values(): void
    {
        $room = MasterRuangan::query()->create([
            'nama_ruangan' => 'Ruang Lama Audit',
            'nama_gedung' => 'Gedung Audit',
            'is_active' => true,
        ]);
        $room->update(['nama_ruangan' => 'Ruang Baru Audit']);

        $entry = SystemAuditLog::query()
            ->where('category', 'data')
            ->where('event', 'updated')
            ->where('subject_type', MasterRuangan::class)
            ->where('subject_id', $room->getKey())
            ->sole();

        $this->assertSame('Ruang Lama Audit', $entry->metadata['changes']['nama_ruangan']['old']);
        $this->assertSame('Ruang Baru Audit', $entry->metadata['changes']['nama_ruangan']['new']);
    }

    public function test_failed_login_audit_masks_identifier_and_never_stores_password(): void
    {
        event(new Failed('web', null, [
            'identifier' => 'person@example.test',
            'password' => 'do-not-store-this',
        ]));

        $entry = SystemAuditLog::query()->where('event', 'login_failed')->sole();

        $this->assertSame('p***@example.test', $entry->metadata['login_identifier_hint']);
        $this->assertStringNotContainsString('do-not-store-this', json_encode($entry->toArray()));
        $this->assertSame('security', $entry->category);

        $securityEvents = app(SystemMonitoringReader::class)->entries('security');
        $dataEvents = app(SystemMonitoringReader::class)->entries('data');
        $this->assertContains('login_failed', array_column($securityEvents, 'event'));
        $this->assertNotContains('login_failed', array_column($dataEvents, 'event'));
    }

    public function test_forbidden_http_response_is_recorded_as_a_security_event(): void
    {
        $this->actingAs(User::factory()->create());
        Route::get('/audit-forbidden-test', fn () => abort(403));

        $this->get('/audit-forbidden-test')->assertForbidden();

        $this->assertDatabaseHas('system_audit_logs', [
            'category' => 'security',
            'event' => 'authorization_denied',
        ]);
    }

    public function test_notification_tab_separates_unread_and_failed_notification_jobs(): void
    {
        $user = User::factory()->create();
        $now = now()->toDateTimeString();

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\HelpdeskNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->getKey(),
            'data' => json_encode(['title' => 'Tiket diperbarui']),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => 'App\\Notifications\\HelpdeskNotification',
            'exception' => 'RuntimeException: Notification job failed',
            'failed_at' => $now,
        ]);

        $entries = app(SystemMonitoringReader::class)->entries('notifications');

        $this->assertCount(2, $entries);
        $this->assertContains('UNREAD', array_column($entries, 'level'));
        $this->assertContains('FAILED', array_column($entries, 'level'));
        $this->assertContains('Tiket diperbarui', array_column($entries, 'message'));
    }

    public function test_old_audit_logs_are_archived_before_the_database_rows_are_removed(): void
    {
        $this->travelTo('2026-12-25 12:00:00');
        $this->useTemporaryStorage();

        $entry = SystemAuditLog::query()->create([
            'category' => 'security',
            'event' => 'login_failed',
            'summary' => 'Login gagal.',
            'metadata' => ['guard' => 'web'],
            'occurred_at' => now()->subDays(91),
        ]);

        $this->artisan('app:archive-system-audit-logs')->assertSuccessful();

        $this->assertDatabaseMissing('system_audit_logs', ['id' => $entry->getKey()]);

        $archivePath = storage_path(
            'app/private/log-archives/2026/09/audit/2026-09-25-'.$entry->getKey().'-'.$entry->getKey().'.jsonl.gz'
        );
        $this->assertFileExists($archivePath);
        $this->assertStringContainsString('login_failed', gzdecode((string) file_get_contents($archivePath)));
    }

    public function test_old_runtime_log_is_archived_and_verified_before_source_file_is_removed(): void
    {
        $this->travelTo('2026-12-25 12:00:00');
        $this->useTemporaryStorage();
        config()->set('logging.default', 'stack');
        config()->set('logging.channels.stack.channels', ['daily']);

        $user = User::factory()->create();
        $room = MasterRuangan::query()->create([
            'nama_ruangan' => 'Ruang Arsip Uji',
            'nama_gedung' => 'Gedung Arsip Uji',
            'is_active' => true,
        ]);
        $ticketId = DB::table('tiket_perbaikan')->insertGetId([
            'user_id' => $user->getKey(),
            'ruangan_id' => $room->getKey(),
            'keluhan' => 'Gangguan perangkat uji',
            'deskripsi' => 'Data untuk pengujian arsip.',
            'created_at' => now()->subDays(100),
            'updated_at' => now()->subDays(100),
        ]);
        $activityId = DB::table('log_data_tiket_perbaikan')->insertGetId([
            'tiket_id' => $ticketId,
            'user_id' => $user->getKey(),
            'kategori_log' => 'Status',
            'data_baru' => 'Open',
            'keterangan' => 'Tiket dibuat untuk pengujian arsip.',
            'created_at' => now()->subDays(91),
        ]);

        $sourcePath = storage_path('logs/laravel-2026-09-25.log');
        file_put_contents($sourcePath, "[2026-09-25 09:00:00] testing.ERROR: Archived runtime failure\n");

        $this->artisan('app:archive-system-audit-logs')->assertSuccessful();

        $archivePath = storage_path('app/private/log-archives/2026/09/runtime/2026-09-25-laravel.log.gz');
        $this->assertFileDoesNotExist($sourcePath);
        $this->assertFileExists($archivePath);
        $this->assertStringContainsString('Archived runtime failure', gzdecode((string) file_get_contents($archivePath)));
        $this->assertDatabaseMissing('log_data_tiket_perbaikan', ['id' => $activityId]);
        $activityArchive = storage_path(
            'app/private/log-archives/2026/09/data/2026-09-25-log_data_tiket_perbaikan-'.$activityId.'-'.$activityId.'.jsonl.gz'
        );
        $this->assertStringContainsString('Tiket dibuat untuk pengujian arsip.', gzdecode((string) file_get_contents($activityArchive)));
    }

    public function test_audit_rows_remain_when_the_existing_archive_cannot_be_verified(): void
    {
        $this->travelTo('2026-12-25 12:00:00');
        $this->useTemporaryStorage();

        $entry = SystemAuditLog::query()->create([
            'category' => 'security',
            'event' => 'login_failed',
            'summary' => 'Login gagal.',
            'occurred_at' => now()->subDays(91),
        ]);

        $archiveDirectory = storage_path('app/private/log-archives/2026/09/audit');
        File::ensureDirectoryExists($archiveDirectory);
        file_put_contents(
            $archiveDirectory.'/2026-09-25-'.$entry->getKey().'-'.$entry->getKey().'.jsonl.gz',
            gzencode('Different archive content.')
        );

        try {
            $this->artisan('app:archive-system-audit-logs');
            $this->fail('The archival command should reject an archive with mismatched content.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('different content', $exception->getMessage());
        }

        $this->assertDatabaseHas('system_audit_logs', ['id' => $entry->getKey()]);
    }

    private function useTemporaryStorage(): void
    {
        $this->temporaryStoragePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'helpdesk-audit-'.Str::uuid();
        File::ensureDirectoryExists($this->temporaryStoragePath.DIRECTORY_SEPARATOR.'logs');
        app()->useStoragePath($this->temporaryStoragePath);
    }
}
