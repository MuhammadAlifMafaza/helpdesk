<?php

namespace Tests\Feature;

use App\Filament\Pages\Monitoring\SystemLogMonitoring;
use App\Models\User;
use App\Services\SystemLogReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemLogMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private ?string $temporaryLogPath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        if ($this->temporaryLogPath !== null && is_file($this->temporaryLogPath)) {
            unlink($this->temporaryLogPath);
        }

        parent::tearDown();
    }

    public function test_super_admin_can_view_and_filter_runtime_logs(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $this->useTemporaryLog("[2026-12-25 10:00:00] testing.ERROR: Database connection failed\nStack trace line\n[2026-12-25 09:00:00] testing.INFO: Routine heartbeat\n");

        Livewire::test(SystemLogMonitoring::class)
            ->set('level', 'ERROR')
            ->set('date', '2026-12-25')
            ->set('search', 'connection')
            ->assertSee('Database connection failed')
            ->assertDontSee('Routine heartbeat');
    }

    public function test_admin_cannot_open_runtime_log_monitoring(): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $this->assertFalse(SystemLogMonitoring::canAccess());

        Livewire::test(SystemLogMonitoring::class)
            ->assertRedirect();
    }

    public function test_month_filter_only_shows_entries_from_the_selected_month(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $this->useTemporaryLog("[2026-12-25 10:00:00] testing.ERROR: December error\n[2026-11-22 10:00:00] testing.ERROR: November error\n");

        Livewire::test(SystemLogMonitoring::class)
            ->set('month', '2026-12')
            ->assertSee('December error')
            ->assertDontSee('November error');
    }

    public function test_technician_cannot_open_runtime_log_monitoring(): void
    {
        $this->actingAs($this->userWithRole('teknisi'));

        $this->assertFalse(SystemLogMonitoring::canAccess());

        Livewire::test(SystemLogMonitoring::class)
            ->assertRedirect();
    }

    public function test_super_admin_can_open_runtime_log_monitoring(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));

        $this->get(route('filament.admin.pages.monitoring-log-sistem'))
            ->assertOk()
            ->assertSee('Monitoring Log Sistem');
    }

    public function test_multiline_log_entries_are_parsed_and_secrets_are_redacted(): void
    {
        $reader = new SystemLogReader;

        $entries = $reader->parse("[2026-12-25 10:00:00] testing.ERROR: Login failed password=hunter2\nStack trace line\n");

        $this->assertCount(1, $entries);
        $this->assertSame('ERROR', $entries[0]['level']);
        $this->assertStringContainsString("\nStack trace line", $entries[0]['message']);
        $this->assertStringContainsString('password=[REDACTED]', $entries[0]['message']);
        $this->assertStringNotContainsString('hunter2', $entries[0]['message']);
    }

    public function test_export_downloads_filtered_logs_as_structured_text(): void
    {
        $this->actingAs($this->userWithRole('super_admin'));
        $this->useTemporaryLog("[2026-12-25 10:00:00] testing.ERROR: Database connection failed\nStack trace line\n[2026-12-25 09:00:00] testing.INFO: Routine heartbeat\n");

        Livewire::test(SystemLogMonitoring::class)
            ->set('level', 'ERROR')
            ->set('date', '2026-12-25')
            ->set('search', 'connection')
            ->call('exportLogs')
            ->assertFileDownloaded(content: "[2026-12-25 10:00:00]\nCATEGORY: runtime\nLEVEL: ERROR\nSOURCE: Runtime Laravel\nEVENT: ERROR\nACTOR: Sistem/tidak diketahui\nMESSAGE:\n  Database connection failed\n  Stack trace line\n");
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function useTemporaryLog(string $contents): void
    {
        $this->temporaryLogPath = tempnam(storage_path('logs'), 'system-log-test-');
        file_put_contents($this->temporaryLogPath, $contents);

        config()->set('logging.default', 'single');
        config()->set('logging.channels.single', [
            'driver' => 'single',
            'path' => $this->temporaryLogPath,
        ]);
    }
}
