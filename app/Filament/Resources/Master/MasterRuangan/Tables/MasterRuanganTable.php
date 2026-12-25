<?php

namespace App\Filament\Resources\Master\MasterRuangan\Tables;

use App\Models\Modules\Master\Ruangan\Models\MasterRuangan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MasterRuanganTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama_ruangan')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query->withCount('tiketPerbaikan')
            )
            ->columns([
                //
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),

                TextColumn::make('nama_ruangan')
                    ->label('Nama Ruangan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nama_gedung')
                    ->label('Nama Gedung')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Tidak Aktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Ruangan')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('toggle_active')
                    ->label(
                        fn (MasterRuangan $record): string => $record->is_active
                            ? 'Nonaktifkan'
                            : 'Aktifkan'
                    )
                    ->icon(
                        fn (MasterRuangan $record): string => $record->is_active
                            ? 'heroicon-o-x-circle'
                            : 'heroicon-o-check-circle'
                    )
                    ->color(
                        fn (MasterRuangan $record): string => $record->is_active
                            ? 'warning'
                            : 'success'
                    )
                    ->requiresConfirmation()
                    ->modalHeading(
                        fn (MasterRuangan $record): string => $record->is_active
                            ? 'Nonaktifkan ruangan?'
                            : 'Aktifkan ruangan?'
                    )
                    ->modalDescription(
                        fn (MasterRuangan $record): string => $record->is_active
                            ? 'Ruangan tidak akan tersedia untuk data baru. '
                                .'Data yang sudah menggunakannya tetap tersimpan.'
                            : 'Ruangan akan tersedia kembali untuk data baru.'
                    )
                    ->action(function (MasterRuangan $record): void {
                        $record->update([
                            'is_active' => ! $record->is_active,
                        ]);

                        Notification::make()
                            ->title(
                                $record->is_active
                                    ? 'Ruangan diaktifkan'
                                    : 'Ruangan dinonaktifkan'
                            )
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->disabled(fn (MasterRuangan $record): bool => $record->tiket_perbaikan_count > 0)
                    ->tooltip('Ruangan yang sudah dipakai tiket tidak dapat dihapus. Nonaktifkan ruangan agar tidak dipakai untuk tiket baru.'),
            ]);
    }
}
