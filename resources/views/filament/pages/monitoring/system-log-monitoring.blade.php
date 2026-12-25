<x-filament-panels::page>
    @php
        $logData = $this->getLogData(app(\App\Services\SystemMonitoringReader::class));
        $levelOrder = ['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'FAILED', 'WARNING', 'UNREAD', 'ACTIVITY', 'INFO', 'READ', 'NOTICE', 'DEBUG'];
        $logGroups = collect($logData['entries']->items())->groupBy('level')->sortBy(function ($entries, $level) use ($levelOrder): int {
            $position = array_search($level, $levelOrder, true);

            return $position === false ? count($levelOrder) : $position;
        });
    @endphp

    <div class="space-y-6">
        <x-filament::section
            heading="Monitoring sistem"
            description="Pantau runtime, keamanan, notifikasi, dan perubahan data. Semua catatan hanya dapat dibaca."
            icon="heroicon-o-shield-check"
            icon-color="primary"
        >
            <div class="flex flex-wrap gap-x-6 gap-y-3 text-sm text-gray-600 dark:text-gray-300">
                <span class="inline-flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-queue-list" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                    <strong class="font-semibold text-gray-950 dark:text-white">{{ $logData['total'] }}</strong>
                    entri {{ strtolower($this->categoryOptions()[$logData['category']]) }} tersedia
                </span>
                @if ($logData['category'] === 'runtime')
                    <span class="inline-flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-eye" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                    Maksimal 500 entri, hingga 2 MB per file log
                    </span>
                @endif
            </div>

            <div class="mt-5 flex flex-wrap gap-2" role="tablist" aria-label="Kategori log sistem">
                @foreach ($this->categoryOptions() as $categoryKey => $categoryLabel)
                    <x-filament::button
                        size="sm"
                        :color="$logData['category'] === $categoryKey ? 'primary' : 'gray'"
                        :outlined="$logData['category'] !== $categoryKey"
                        wire:click="$set('category', '{{ $categoryKey }}')"
                        role="tab"
                        :aria-selected="$logData['category'] === $categoryKey"
                    >
                        {{ $categoryLabel }}
                    </x-filament::button>
                @endforeach
            </div>

            <div class="mt-4 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {{ $logData['status']['state'] === 'available' ? 'border-success-200 bg-success-50 text-success-800 dark:border-success-800 dark:bg-success-950/30 dark:text-success-200' : 'border-warning-200 bg-warning-50 text-warning-800 dark:border-warning-800 dark:bg-warning-950/30 dark:text-warning-200' }}" role="status">
                <x-filament::icon :icon="$logData['status']['state'] === 'available' ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-triangle'" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>{{ $logData['status']['message'] }}</span>
            </div>

            <x-slot name="footer">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                    <span>Log aktivitas data:</span>
                    <x-filament::link :href="\App\Filament\Resources\LogPerbaikans\LogPerbaikanResource::getUrl()" icon="heroicon-m-wrench-screwdriver">
                        Timeline Perbaikan
                    </x-filament::link>
                    <span aria-hidden="true">·</span>
                    <x-filament::link :href="\App\Filament\Resources\LogPengajuanBarang\LogPengajuanBarangResource::getUrl()" icon="heroicon-m-archive-box">
                        Timeline Pengajuan Barang
                    </x-filament::link>
                </div>
            </x-slot>
        </x-filament::section>

        <x-filament::section
            heading="Filter log"
            description="Filter hanya diterapkan pada kategori yang dipilih."
            icon="heroicon-o-funnel"
            icon-color="gray"
            collapsible
            collapsed
        >
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(16rem,2fr)_minmax(10rem,1fr)_minmax(11rem,1fr)_minmax(12rem,1fr)_auto] xl:items-end">
                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    <span>Cari pesan</span>
                    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                        <x-filament::input
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            placeholder="Pesan atau stack trace"
                            aria-label="Cari pesan log"
                        />
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    <span>Level</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="level" aria-label="Filter berdasarkan level">
                            @foreach ($this->levelOptions() as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    <span>Bulan</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="month" wire:model.live="month" aria-label="Filter berdasarkan bulan" />
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    <span>Tanggal</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="date" aria-label="Filter berdasarkan tanggal" />
                    </x-filament::input.wrapper>
                </label>

                <x-filament::button
                    color="gray"
                    outlined
                    icon="heroicon-m-arrow-path"
                    wire:click="resetFilters"
                >
                    Reset
                </x-filament::button>
            </div>

            <x-slot name="footer">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Export hanya berisi hasil cocok di kategori ini, termasuk halaman berikutnya.</p>
                    <x-filament::button
                        icon="heroicon-m-arrow-down-tray"
                        wire:click="exportLogs"
                        wire:loading.attr="disabled"
                        wire:target="exportLogs"
                    >
                        Export file log
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::section>

        <x-filament::section
            :heading="'Entri '.$this->categoryOptions()[$logData['category']]"
            :description="'Menampilkan '.$logData['entries']->count().' dari '.$logData['entries']->total().' hasil filter.'"
            icon="heroicon-o-document-text"
            icon-color="gray"
            :content-before="true"
        >
            <div class="space-y-4">
                @forelse ($logGroups as $groupLevel => $entries)
                    @php($badgeColor = match ($groupLevel) {
                        'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY' => 'danger',
                        'WARNING' => 'warning',
                        'NOTICE' => 'info',
                        default => 'gray',
                    })
                    <section class="overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
                        <header class="flex items-center justify-between gap-3 bg-gray-50 px-4 py-3 dark:bg-white/5 sm:px-5">
                            <div class="flex items-center gap-3">
                                <x-filament::badge :color="$badgeColor" size="sm">{{ $groupLevel }}</x-filament::badge>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $entries->count() }} entri</span>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Terbaru lebih dahulu</span>
                        </header>

                        <div class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($entries as $entry)
                                <details class="group">
                                    <summary class="flex cursor-pointer list-none items-start gap-3 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-white/[0.03] sm:items-center sm:px-5">
                                        <x-filament::icon icon="heroicon-m-chevron-right" class="mt-0.5 h-4 w-4 shrink-0 text-gray-400 transition-transform group-open:rotate-90 sm:mt-0" />
                                        <time class="w-40 shrink-0 font-mono text-xs text-gray-500 dark:text-gray-400" datetime="{{ $entry['timestamp'] }}">{{ $entry['timestamp'] }}</time>
                                        <span class="min-w-0 flex-1 truncate text-sm text-gray-700 dark:text-gray-200">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($entry['message']), 180) }}</span>
                                        @if (filled($entry['actor']))
                                            <span class="hidden max-w-40 shrink-0 truncate text-xs text-gray-500 dark:text-gray-400 lg:inline">{{ $entry['actor'] }}</span>
                                        @endif
                                        <span class="hidden shrink-0 text-xs text-primary-600 group-open:hidden dark:text-primary-400 sm:inline">Lihat detail</span>
                                    </summary>
                                    <div class="border-t border-gray-100 bg-gray-50/70 px-4 py-4 dark:border-white/10 dark:bg-black/10 sm:pl-12 sm:pr-5">
                                        <pre class="max-h-96 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-white p-3 font-mono text-xs leading-5 text-gray-700 ring-1 ring-gray-950/5 dark:bg-gray-950 dark:text-gray-300 dark:ring-white/10">{{ $entry['message'] }}</pre>
                                        @if ($entry['metadata'] !== [])
                                            <dl class="mt-3 grid gap-x-4 gap-y-2 rounded-lg border border-gray-200 bg-white p-3 text-xs dark:border-white/10 dark:bg-gray-950 sm:grid-cols-[max-content_1fr]">
                                                @foreach ($entry['metadata'] as $key => $value)
                                                    <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ str($key)->replace('_', ' ')->headline() }}</dt>
                                                    <dd class="break-all text-gray-700 dark:text-gray-300">{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</dd>
                                                @endforeach
                                            </dl>
                                        @endif
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-gray-300 px-6 py-14 text-center dark:border-white/20">
                        <x-filament::icon icon="heroicon-o-document-magnifying-glass" class="h-8 w-8 text-gray-400" />
                        <p class="font-medium text-gray-950 dark:text-white">Tidak ada log ditemukan</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Coba ubah filter atau periksa kembali ketersediaan file log.</p>
                    </div>
                @endforelse
            </div>

            <x-slot name="footer">
                <div class="flex items-center justify-between gap-4">
                    <x-filament::button
                        color="gray"
                        size="sm"
                        outlined
                        icon="heroicon-m-chevron-left"
                        wire:click="$set('page', {{ max(1, $logData['entries']->currentPage() - 1) }})"
                        :disabled="! $logData['entries']->previousPageUrl()"
                    >
                        Sebelumnya
                    </x-filament::button>
                    <span class="text-center text-sm text-gray-500 dark:text-gray-400">
                        Halaman {{ $logData['entries']->currentPage() }} dari {{ max(1, $logData['entries']->lastPage()) }}
                    </span>
                    <x-filament::button
                        color="gray"
                        size="sm"
                        outlined
                        icon="heroicon-m-chevron-right"
                        icon-position="after"
                        wire:click="$set('page', {{ min($logData['entries']->lastPage(), $logData['entries']->currentPage() + 1) }})"
                        :disabled="! $logData['entries']->hasMorePages()"
                    >
                        Berikutnya
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::section>
    </div>
</x-filament-panels::page>
