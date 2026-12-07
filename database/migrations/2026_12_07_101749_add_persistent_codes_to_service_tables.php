<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tiket_perbaikan', function (Blueprint $table): void {
            $table->string('kode_tiket', 32)->nullable()->unique();
        });

        Schema::table('pengajuan_barang', function (Blueprint $table): void {
            $table->string('kode_pengajuan', 32)->nullable()->unique();
        });

        $this->backfillCodes('tiket_perbaikan', 'kode_tiket', 'TK');
        $this->backfillCodes('pengajuan_barang', 'kode_pengajuan', 'PJB');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_barang', function (Blueprint $table): void {
            $table->dropUnique(['kode_pengajuan']);
            $table->dropColumn('kode_pengajuan');
        });

        Schema::table('tiket_perbaikan', function (Blueprint $table): void {
            $table->dropUnique(['kode_tiket']);
            $table->dropColumn('kode_tiket');
        });
    }

    private function backfillCodes(string $table, string $codeColumn, string $prefix): void
    {
        $firstIdsByDate = DB::table($table)
            ->selectRaw('DATE(created_at) as created_date, MIN(id) as first_id')
            ->groupByRaw('DATE(created_at)')
            ->pluck('first_id', 'created_date');

        DB::table($table)
            ->whereNull($codeColumn)
            ->orderBy('id')
            ->chunkById(500, function ($records) use ($codeColumn, $firstIdsByDate, $prefix, $table): void {
                foreach ($records as $record) {
                    $createdAt = Carbon::parse($record->created_at);
                    $firstId = (int) $firstIdsByDate[$createdAt->toDateString()];
                    $sequence = ((int) $record->id - $firstId) + 1;
                    $code = sprintf('%s-%s-%04d', $prefix, $createdAt->format('dmY'), $sequence);

                    DB::table($table)
                        ->where('id', $record->id)
                        ->update([$codeColumn => $code]);
                }
            });
    }
};
