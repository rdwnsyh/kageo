<?php

namespace Tests\Feature;

use App\Filament\Resources\PenetapanNupBmnResource\Pages\ListPenetapanNupBmn;
use App\Models\DataKoleksi;
use App\Models\User;
use Database\Seeders\PenetapanNupBmnDummySeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PenetapanNupBmnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Role::firstOrCreate(['name' => 'Admin BMN', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'update_penetapan::nup::bmn', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Admin BMN');
        $user->givePermissionTo('update_penetapan::nup::bmn');
        $this->actingAs($user);

        $this->seed(PenetapanNupBmnDummySeeder::class);
    }

    public function test_seeder_membuat_data_belum_dan_sudah_nup(): void
    {
        $dummy = DataKoleksi::where('nama_koleksi', 'like', '[DUMMY NUP]%');

        $this->assertSame(10, (clone $dummy)->count());
        $this->assertSame(6, (clone $dummy)->whereNull('nup_bmn')->count());
        $this->assertSame(0, (clone $dummy)->whereNull('no_registrasi')->count());

        // Aman dijalankan ulang: tidak menduplikasi & nomor registrasi tetap.
        $noReg = (clone $dummy)->orderBy('id')->pluck('no_registrasi');
        $this->seed(PenetapanNupBmnDummySeeder::class);
        $this->assertSame(10, (clone $dummy)->count());
        $this->assertEquals($noReg, (clone $dummy)->orderBy('id')->pluck('no_registrasi'));
    }

    private function record(): DataKoleksi
    {
        return DataKoleksi::where('nama_koleksi', '[DUMMY NUP] Kuarsa Bening Pacitan')->firstOrFail();
    }

    public function test_kolom_nup_tampil_sebagai_edit_inline(): void
    {
        Livewire::test(ListPenetapanNupBmn::class)
            ->assertSee('Belum ditetapkan')
            ->assertSee('Simpan (Enter)')
            ->assertSee('simpanNupBmn');
    }

    public function test_nup_tersimpan_lewat_simpan_inline(): void
    {
        $record = $this->record();

        Livewire::test(ListPenetapanNupBmn::class)
            ->call('simpanNupBmn', (string) $record->getKey(), ' 6060105005000200 ');

        $this->assertSame('6060105005000200', $record->fresh()->nup_bmn);
    }

    public function test_nup_maksimal_50_karakter(): void
    {
        $record = $this->record();

        Livewire::test(ListPenetapanNupBmn::class)
            ->call('simpanNupBmn', (string) $record->getKey(), str_repeat('1', 51));

        $this->assertNull($record->fresh()->nup_bmn);
    }

    public function test_role_yang_hanya_bisa_melihat_tidak_bisa_ubah_nup(): void
    {
        Role::firstOrCreate(['name' => 'Manajemen', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_penetapan_nup_bmn', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Manajemen');
        $user->givePermissionTo('view_penetapan_nup_bmn');
        $this->actingAs($user);

        $record = $this->record();

        Livewire::test(ListPenetapanNupBmn::class)
            ->assertSee('Belum ditetapkan')
            ->assertDontSee('Simpan (Enter)')
            ->call('simpanNupBmn', (string) $record->getKey(), '123');

        $this->assertNull($record->fresh()->nup_bmn);
    }
}
