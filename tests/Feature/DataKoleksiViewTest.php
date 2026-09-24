<?php

namespace Tests\Feature;

use App\Filament\Resources\DataKoleksiResource\Pages\ListDataKoleksis;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCollectionScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataKoleksiViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_kurator_and_verifikator_can_view_records_in_various_workflow_statuses(): void
    {
        Role::firstOrCreate(['name' => 'Kurator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Verifikator', 'guard_name' => 'web']);

        $kelompok = KelompokKoleksi::create([
            'name' => 'Batuan',
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        $user = User::factory()->create();
        $user->assignRole(['Kurator', 'Verifikator']);

        UserCollectionScope::create([
            'user_id' => $user->id,
            'role_name' => 'Kurator',
            'kelompok_koleksi_id' => $kelompok->id,
        ]);

        UserCollectionScope::create([
            'user_id' => $user->id,
            'role_name' => 'Verifikator',
            'kelompok_koleksi_id' => $kelompok->id,
        ]);

        $recordVerifikator = DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => 'Fosil Test 1',
            'kelompok_koleksi_id' => $kelompok->id,
            'workflow_status' => DataKoleksi::WORKFLOW_VERIFIKATOR,
        ]);

        $this->actingAs($user);

        // Record should be resolvable via applyRoleScopeToDataKoleksiQuery without throwing 404 / empty result
        $resolved = $user->applyRoleScopeToDataKoleksiQuery(DataKoleksi::query())->find($recordVerifikator->id);

        $this->assertNotNull($resolved);
        $this->assertEquals($recordVerifikator->id, $resolved->id);
    }

    public function test_user_with_kurator_and_verifikator_roles_gets_both_role_tabs(): void
    {
        Role::firstOrCreate(['name' => 'Kurator', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Verifikator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole(['Kurator', 'Verifikator']);

        $this->actingAs($user);

        $page = new ListDataKoleksis;
        $tabs = $page->getTabs();

        $this->assertArrayHasKey('menunggu_kurator', $tabs);
        $this->assertArrayHasKey('terkirim_ke_verifikator', $tabs);
        $this->assertArrayHasKey('menunggu_verifikasi', $tabs);
        $this->assertArrayHasKey('terkirim_ke_registrar', $tabs);
        $this->assertArrayHasKey('dikembalikan_ke_kurator', $tabs);
    }
}
