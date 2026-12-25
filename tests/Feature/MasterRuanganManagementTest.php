<?php

namespace Tests\Feature;

use App\Filament\Resources\Master\MasterRuangan\Pages\EditMasterRuangan;
use App\Filament\Resources\Master\MasterRuangan\Pages\ListMasterRuangan;
use App\Models\Modules\Master\Ruangan\Models\MasterRuangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterRuanganManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->actingAs($admin);
    }

    public function test_room_status_filter_shows_only_rooms_with_selected_status(): void
    {
        $activeRoom = MasterRuangan::create([
            'nama_ruangan' => 'Ruang Aktif Uji',
            'nama_gedung' => 'Gedung Uji',
            'is_active' => true,
        ]);
        $inactiveRoom = MasterRuangan::create([
            'nama_ruangan' => 'Ruang Nonaktif Uji',
            'nama_gedung' => 'Gedung Uji',
            'is_active' => false,
        ]);

        Livewire::test(ListMasterRuangan::class)
            ->filterTable('is_active', true)
            ->assertCanSeeTableRecords([$activeRoom])
            ->assertCanNotSeeTableRecords([$inactiveRoom]);

        Livewire::test(ListMasterRuangan::class)
            ->filterTable('is_active', false)
            ->assertCanSeeTableRecords([$inactiveRoom])
            ->assertCanNotSeeTableRecords([$activeRoom]);
    }

    public function test_room_can_be_disabled_and_reenabled_from_the_list(): void
    {
        $room = MasterRuangan::create([
            'nama_ruangan' => 'Ruang Toggle Uji',
            'nama_gedung' => 'Gedung Uji',
            'is_active' => true,
        ]);

        Livewire::test(ListMasterRuangan::class)
            ->callTableAction('toggle_active', $room)
            ->assertNotified();

        $this->assertDatabaseHas('master_ruangan', [
            'id' => $room->id,
            'is_active' => false,
        ]);

        Livewire::test(ListMasterRuangan::class)
            ->callTableAction('toggle_active', $room->refresh())
            ->assertNotified();

        $this->assertDatabaseHas('master_ruangan', [
            'id' => $room->id,
            'is_active' => true,
        ]);
    }

    public function test_room_used_by_ticket_cannot_be_deleted_from_the_list_or_edit_page(): void
    {
        $user = User::factory()->create();
        $room = MasterRuangan::create([
            'nama_ruangan' => 'Ruang Dipakai Uji',
            'nama_gedung' => 'Gedung Uji',
            'is_active' => true,
        ]);

        DB::table('tiket_perbaikan')->insert([
            'user_id' => $user->id,
            'ruangan_id' => $room->id,
            'keluhan' => 'Tiket yang mencegah penghapusan ruangan',
            'deskripsi' => 'Tiket uji relasi ruangan',
            'deleted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::test(ListMasterRuangan::class)
            ->assertTableActionDisabled('delete', $room);

        Livewire::test(EditMasterRuangan::class, ['record' => $room->id])
            ->assertActionDisabled('delete');

        $this->assertDatabaseHas('master_ruangan', [
            'id' => $room->id,
        ]);
    }

    public function test_user_relations_resolve_ticket_and_item_request_references(): void
    {
        $user = User::factory()->create();
        $room = MasterRuangan::create([
            'nama_ruangan' => 'Ruang Relasi Uji',
            'nama_gedung' => 'Gedung Uji',
            'is_active' => true,
        ]);

        $ticketId = DB::table('tiket_perbaikan')->insertGetId([
            'user_id' => $user->id,
            'ruangan_id' => $room->id,
            'keluhan' => 'Keluhan uji relasi',
            'deskripsi' => 'Deskripsi uji relasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $requestId = DB::table('pengajuan_barang')->insertGetId([
            'user_id' => $user->id,
            'nama_barang' => 'Barang uji relasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ticket = $user->tiketPerbaikan()->findOrFail($ticketId);
        $itemRequest = $user->pengajuanBarang()->findOrFail($requestId);

        $this->assertTrue($ticket->user->is($user));
        $this->assertTrue($itemRequest->user->is($user));
    }
}
