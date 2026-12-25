<?php

namespace App\Filament\Pages\Monitoring;

use App\Services\SystemMonitoringReader;
use Filament\Pages\Page;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class SystemLogMonitoring extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static UnitEnum|string|null $navigationGroup = 'Monitoring';

    protected static ?string $navigationLabel = 'Log Sistem';

    protected static ?string $title = 'Monitoring Log Sistem';

    protected static ?string $slug = 'monitoring-log-sistem';

    protected string $view = 'filament.pages.monitoring.system-log-monitoring';

    public string $search = '';

    public string $level = '';

    public string $date = '';

    public string $month = '';

    public string $category = 'runtime';

    public int $page = 1;

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('super_admin') ?? false;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedLevel(): void
    {
        $this->page = 1;
    }

    public function updatedDate(): void
    {
        $this->page = 1;
    }

    public function updatedMonth(): void
    {
        $this->page = 1;
    }

    public function updatedCategory(): void
    {
        $this->reset(['search', 'level', 'date', 'month', 'page']);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'level', 'date', 'month', 'page']);
    }

    public function exportLogs(SystemMonitoringReader $reader): StreamedResponse
    {
        $entries = $this->filteredEntries($reader);
        $contents = collect($entries)
            ->map(function (array $entry): string {
                $message = preg_replace('/^/m', '  ', $entry['message']) ?? $entry['message'];
                $context = $entry['metadata'] === []
                    ? ''
                    : 'CONTEXT: '.json_encode($entry['metadata'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

                return "[{$entry['timestamp']}]\nCATEGORY: {$this->validCategory()}\nLEVEL: {$entry['level']}\nSOURCE: {$entry['source']}\nEVENT: {$entry['event']}\nACTOR: ".($entry['actor'] ?? 'Sistem/tidak diketahui')."\n{$context}MESSAGE:\n{$message}\n";
            })
            ->implode("\n---\n");

        return response()->streamDownload(
            function () use ($contents): void {
                echo $contents;
            },
            'system-log-'.now()->format('Ymd-His').'.log',
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    /**
     * @return array{entries: LengthAwarePaginator, total: int}
     */
    public function getLogData(SystemMonitoringReader $reader): array
    {
        $category = $this->validCategory();
        $entries = $reader->entries($category);
        $filteredEntries = $this->filterEntries($entries);

        $currentPage = max(1, $this->page);
        $pageEntries = array_slice($filteredEntries, ($currentPage - 1) * 50, 50);

        return [
            'entries' => new LengthAwarePaginator(
                $pageEntries,
                count($filteredEntries),
                50,
                $currentPage,
                ['path' => request()->url(), 'pageName' => 'page']
            ),
            'total' => count($entries),
            'category' => $category,
            'status' => $reader->sourceStatus($category),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function categoryOptions(): array
    {
        return [
            'runtime' => 'Runtime',
            'security' => 'Keamanan',
            'notifications' => 'Notifikasi',
            'data' => 'Aktivitas Data',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function levelOptions(): array
    {
        return match ($this->validCategory()) {
            'notifications' => ['' => 'Semua status', 'UNREAD' => 'Belum dibaca', 'READ' => 'Sudah dibaca', 'FAILED' => 'Gagal dikirim'],
            'data' => ['' => 'Semua aktivitas', 'ACTIVITY' => 'Timeline', 'INFO' => 'Audit CRUD'],
            'security' => ['' => 'Semua jenis', 'INFO' => 'Berhasil', 'WARNING' => 'Perlu perhatian'],
            default => [
                '' => 'Semua level',
                'DEBUG' => 'DEBUG',
                'INFO' => 'INFO',
                'NOTICE' => 'NOTICE',
                'WARNING' => 'WARNING',
                'ERROR' => 'ERROR',
                'CRITICAL' => 'CRITICAL',
                'ALERT' => 'ALERT',
                'EMERGENCY' => 'EMERGENCY',
            ],
        };
    }

    private function validCategory(): string
    {
        return array_key_exists($this->category, $this->categoryOptions()) ? $this->category : 'runtime';
    }

    /**
     * @param  array<int, array{timestamp: string, level: string, message: string}>|null  $entries
     * @return array<int, array{timestamp: string, level: string, message: string}>
     */
    private function filteredEntries(SystemMonitoringReader $reader): array
    {
        return $this->filterEntries($reader->entries($this->validCategory()));
    }

    /**
     * @param  array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>  $entries
     * @return array<int, array{timestamp: string, level: string, message: string, source: string, event: string, metadata: array<string, mixed>, actor: ?string}>
     */
    private function filterEntries(array $entries): array
    {
        $allowedLevels = array_keys($this->levelOptions());
        $selectedLevel = in_array(Str::upper($this->level), $allowedLevels, true) ? Str::upper($this->level) : '';
        $search = Str::lower(Str::limit(trim($this->search), 150, ''));
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date) === 1 ? $this->date : '';
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1 ? $this->month : '';

        return array_values(array_filter($entries, function (array $entry) use ($selectedLevel, $search, $date, $month): bool {
            $searchable = Str::lower(implode(' ', [
                $entry['message'],
                $entry['source'],
                $entry['event'],
                $entry['actor'] ?? '',
                json_encode($entry['metadata'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '',
            ]));

            return ($selectedLevel === '' || $entry['level'] === $selectedLevel)
                && ($date === '' || str_starts_with($entry['timestamp'], $date))
                && ($month === '' || str_starts_with($entry['timestamp'], $month))
                && ($search === '' || str_contains($searchable, $search));
        }));
    }
}
