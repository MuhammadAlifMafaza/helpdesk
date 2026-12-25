<?php

namespace App\Providers;

use App\Listeners\RecordSecurityAuditEvents;
use App\Models\Modules\Master\Barang\Models\MasterKategoriBarang;
use App\Models\Modules\Master\Ruangan\Models\MasterRuangan;
use App\Models\Modules\Teknisi\Models\KegiatanTeknisi;
use App\Models\User;
use App\Observers\SystemAuditObserver;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([User::class, MasterRuangan::class, MasterKategoriBarang::class, KegiatanTeknisi::class] as $model) {
            $model::observe(SystemAuditObserver::class);
        }

        Event::listen([
            Login::class,
            Failed::class,
            Logout::class,
            Lockout::class,
            PasswordReset::class,
            PasswordResetLinkSent::class,
        ], RecordSecurityAuditEvents::class);

        Table::configureUsing(function (Table $table): void {
            $table
                ->filtersLayout(FiltersLayout::Dropdown)
                ->columnManagerColumns(2)
                ->deferColumnManager(false);
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = mb_strtolower(trim((string) $request->input(
                'identifier',
                $request->input('email', ''),
            )));

            return Limit::perMinute(5)->by(Str::transliterate($identifier.'|'.$request->ip()));
        });

        /*
        |----------------------------------------------------------------------
        | Locale Carbon → bahasa Indonesia
        |----------------------------------------------------------------------
        | Menyinkronkan locale Carbon dengan APP_LOCALE sehingga format
        | tanggal berbasis terjemahan (translatedFormat, diffForHumans)
        | menampilkan nama bulan & waktu relatif dalam bahasa Indonesia
        | ("24 Okt 2026", "3 jam yang lalu") alih-alih bahasa Inggris.
        |
        | Catatan: token format PHP polos (format('d M Y')) tidak
        | terpengaruh locale — gunakan translatedFormat() untuk teks bulan.
        */
        $locale = config('app.locale');

        Carbon::setLocale($locale);
        CarbonImmutable::setLocale($locale);
    }
}
