<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\User;
use App\Models\UserCollectionScope;
use Database\Seeders\ShieldSeeder;
use Database\Seeders\TestingUserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman Data Users tidak boleh N+1: jumlah query tidak ikut bertambah
 * seiring jumlah user (kolom roles & scope koleksi di-eager-load).
 */
class UserListQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function buatUserDenganScope(int $jumlah): void
    {
        $kelompok = KelompokKoleksi::create(['name' => 'Batuan', 'kategori_bmn' => '13.02.05']);
        $jenis = JenisKoleksi::create(['nama_jenis_koleksi' => 'Beku', 'kelompok_koleksi_id' => $kelompok->id]);

        User::factory()->count($jumlah)->create()->each(function (User $user) use ($kelompok, $jenis) {
            $user->assignRole('Kurator');
            UserCollectionScope::create(['user_id' => $user->id, 'role_name' => 'Kurator', 'kelompok_koleksi_id' => $kelompok->id]);
            UserCollectionScope::create(['user_id' => $user->id, 'role_name' => 'Kurator', 'jenis_koleksi_id' => $jenis->id]);
        });
    }

    private function hitungQueryRender(): int
    {
        $page = Livewire::test(ListUsers::class)->set('tableRecordsPerPage', 50);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $page->call('$refresh');
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlah;
    }

    public function test_jumlah_query_tidak_bertambah_seiring_jumlah_user(): void
    {
        $this->seed(ShieldSeeder::class);
        $this->seed(TestingUserSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::where('email', 'superadmin@kageo.id')->firstOrFail());

        $this->buatUserDenganScope(3);
        $sedikit = $this->hitungQueryRender();

        $this->buatUserDenganScope(15);
        $banyak = $this->hitungQueryRender();

        $this->assertSame($sedikit, $banyak, "Query naik dari {$sedikit} ke {$banyak} saat user bertambah (N+1)");

        Livewire::test(ListUsers::class)
            ->assertSee('Batuan')
            ->assertSee('Beku');
    }
}
