<?php

namespace App\Filament\Resources\Master\MasterRuangan\Pages;

use App\Filament\Resources\Master\MasterRuangan\MasterRuanganResource;
use App\Models\Modules\Master\Ruangan\Models\MasterRuangan;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterRuangan extends EditRecord
{
    protected static string $resource = MasterRuanganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->label('Hapus')
                ->disabled(fn (MasterRuangan $record): bool => $record->hasTiketPerbaikan())
                ->tooltip('Ruangan yang sudah dipakai tiket tidak dapat dihapus. Nonaktifkan ruangan agar tidak dipakai untuk tiket baru.'),
        ];
    }
}
