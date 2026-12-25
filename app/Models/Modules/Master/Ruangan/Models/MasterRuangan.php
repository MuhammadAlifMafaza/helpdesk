<?php

namespace App\Models\Modules\Master\Ruangan\Models;

use App\Models\Modules\Perbaikan\Models\TiketPerbaikan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_ruangan', 'nama_gedung', 'is_active'])]
class MasterRuangan extends Model
{
    //
    protected $table = 'master_ruangan';

    protected $fillable = [
        'nama_ruangan',
        'nama_gedung',
        'is_active',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function tiketPerbaikan(): HasMany
    {
        return $this->hasMany(TiketPerbaikan::class, 'ruangan_id')
            ->withTrashed();
    }

    public function hasTiketPerbaikan(): bool
    {
        return $this->tiketPerbaikan()->exists();
    }
}
