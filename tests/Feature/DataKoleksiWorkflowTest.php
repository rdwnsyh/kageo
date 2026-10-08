<?php

namespace Tests\Feature;

use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Resources\DataKoleksiResource\Pages\EditDataKoleksi;
use App\Filament\Resources\DataKoleksiResource\Pages\ListDataKoleksis;
use App\Filament\Resources\DataKoleksiResource\Pages\ViewDataKoleksi;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Database\Seeders\TestingUserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DataKoleksiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ShieldSeeder::class);
        $this->seed(TestingUserSeeder::class);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function seededUser(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function koleksi(string $status): DataKoleksi
    {
        $kelompok = KelompokKoleksi::create([
            'name' => 'Batuan',
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);

        return DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => 'Fosil Test',
            'kode_koleksi' => 'BTN',
            'kelompok_koleksi_id' => $kelompok->id,
            'workflow_status' => $status,
        ]);
    }

    public function test_filter_status_workflow_sama_dengan_tab_per_role(): void
    {
        $expected = [
            'Petugas Data Entry' => ['Draft', 'Terkirim / Dalam Proses'],
            'Kurator' => ['Menunggu Kurator', 'Terkirim ke Verifikator', 'Dikembalikan ke Kurator'],
            'Verifikator' => ['Menunggu Verifikasi', 'Dikembalikan ke Verifikator', 'Terkirim ke Registrar', 'Dikembalikan ke Kurator'],
            'Registrar' => ['Menunggu Registrar', 'Selesai', 'Dikembalikan ke Verifikator'],
        ];

        foreach ($expected as $role => $labels) {
            $user = $this->userWithRole($role);
            $this->actingAs($user);

            $groups = DataKoleksiResource::workflowStatusGroups($user);
            $tabs = (new ListDataKoleksis)->getTabs();

            $this->assertSame($labels, array_values(array_column($groups, 'label')), $role);
            $this->assertSame(array_keys($groups), array_keys($tabs), $role);
        }
    }

    public function test_timeline_memisahkan_catatan_dan_alasan_pengembalian(): void
    {
        $this->actingAs($this->userWithRole('Kurator'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_DRAFT);

        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_KURATOR, 'catatan ke kurator');
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_VERIFIKATOR, 'catatan ke verifikator');
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR, 'alasan dikembalikan');

        $steps = collect($record->workflowTimeline()['steps'])->keyBy('label');

        $this->assertSame('catatan ke kurator', $steps['Kurasi']['note']);
        $this->assertSame('alasan dikembalikan', $steps['Kurasi']['return_note']);
        $this->assertSame('catatan ke verifikator', $steps['Verifikasi']['note']);
        $this->assertNull($steps['Verifikasi']['return_note']);

        $html = view('filament.data-koleksi.workflow-timeline', [
            'record' => $record,
            'timeline' => $record->workflowTimeline(),
        ])->render();

        $this->assertStringContainsString('Alasan Pengembalian', $html);
        $this->assertStringContainsString('catatan ke kurator', $html);
    }

    public function test_timeline_entry_data_menampilkan_pembuat_saat_langsung_diteruskan(): void
    {
        $dataEntry = $this->userWithRole('Petugas Data Entry');
        $this->actingAs($dataEntry);
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_VERIFIKATOR);

        $steps = collect($record->workflowTimeline()['steps'])->keyBy('label');

        $this->assertSame('done', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['done_at']);
        $this->assertStringContainsString($dataEntry->name, $steps['Entry Data']['done_by']);
        $this->assertNotNull($steps['Kurasi']['at']);
    }

    public function test_tombol_kembalikan_tidak_ada_di_tabel(): void
    {
        foreach ([
            'verifikator@kageo.id' => DataKoleksi::WORKFLOW_VERIFIKATOR,
            'registrar@kageo.id' => DataKoleksi::WORKFLOW_REGISTRAR,
            'superadmin@kageo.id' => DataKoleksi::WORKFLOW_VERIFIKATOR,
        ] as $email => $status) {
            $this->actingAs($this->seededUser($email));
            DataKoleksi::query()->delete();
            $this->koleksi($status);

            // assertTableActionDoesNotExist() milik Filament tidak menegaskan apa pun
            // bila aksinya ada, jadi dicek langsung ke tabelnya.
            $table = Livewire::test(ListDataKoleksis::class)->instance()->getTable();

            $this->assertNull($table->getAction('kembalikan_ke_kurator'), $email);
            $this->assertNull($table->getAction('kembalikan_ke_verifikator'), $email);
        }
    }

    public function test_verifikator_bisa_kembalikan_ke_kurator_dari_view_dan_edit(): void
    {
        $this->actingAs($this->seededUser('verifikator@kageo.id'));

        foreach ([ViewDataKoleksi::class, EditDataKoleksi::class] as $page) {
            $record = $this->koleksi(DataKoleksi::WORKFLOW_VERIFIKATOR);

            Livewire::test($page, ['record' => $record->getRouteKey()])
                ->assertActionVisible('kembalikan_ke_kurator')
                ->assertActionHidden('kembalikan_ke_verifikator')
                ->callAction('kembalikan_ke_kurator', ['catatan' => 'ukuran salah'])
                ->assertHasNoActionErrors();

            $record->refresh();
            $this->assertSame(DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR, $record->workflow_status, $page);
            $this->assertSame('ukuran salah', $record->workflow_histories()->get()->last()->catatan, $page);

            $record->delete();
        }
    }

    public function test_registrar_bisa_kembalikan_ke_verifikator_dari_view_dan_edit(): void
    {
        $this->actingAs($this->seededUser('registrar@kageo.id'));

        foreach ([ViewDataKoleksi::class, EditDataKoleksi::class] as $page) {
            $record = $this->koleksi(DataKoleksi::WORKFLOW_REGISTRAR);

            Livewire::test($page, ['record' => $record->getRouteKey()])
                ->assertActionVisible('kembalikan_ke_verifikator')
                ->assertActionHidden('kembalikan_ke_kurator')
                ->callAction('kembalikan_ke_verifikator', ['catatan' => 'foto buram'])
                ->assertHasNoActionErrors();

            $record->refresh();
            $this->assertSame(DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR, $record->workflow_status, $page);
            $this->assertSame('foto buram', $record->workflow_histories()->get()->last()->catatan, $page);

            $record->delete();
        }
    }

    public function test_kembalikan_wajib_isi_alasan(): void
    {
        $this->actingAs($this->seededUser('verifikator@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_VERIFIKATOR);

        Livewire::test(ViewDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->callAction('kembalikan_ke_kurator', ['catatan' => ''])
            ->assertHasActionErrors(['catatan' => 'required']);

        $this->assertSame(DataKoleksi::WORKFLOW_VERIFIKATOR, $record->refresh()->workflow_status);
    }

    public function test_tombol_kembalikan_tersembunyi_di_luar_antrian_role(): void
    {
        $this->actingAs($this->seededUser('verifikator@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_REGISTRAR);

        Livewire::test(ViewDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->assertActionHidden('kembalikan_ke_kurator')
            ->assertActionHidden('kembalikan_ke_verifikator');

        $this->actingAs($this->seededUser('kurator@kageo.id'));
        $record->update(['workflow_status' => DataKoleksi::WORKFLOW_KURATOR]);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->assertActionHidden('kembalikan_ke_kurator')
            ->assertActionHidden('kembalikan_ke_verifikator');

        $this->actingAs($this->seededUser('admin@kageo.id'));
        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->assertActionHidden('kembalikan_ke_kurator')
            ->assertActionHidden('kembalikan_ke_verifikator');
    }

    public function test_update_draft_hanya_untuk_data_entry_saat_status_draft(): void
    {
        $cases = [
            ['dataentry@kageo.id', DataKoleksi::WORKFLOW_DRAFT, true],
            ['superadmin@kageo.id', DataKoleksi::WORKFLOW_DRAFT, false],
            ['admin@kageo.id', DataKoleksi::WORKFLOW_DRAFT, false],
            ['kurator@kageo.id', DataKoleksi::WORKFLOW_KURATOR, false],
            ['verifikator@kageo.id', DataKoleksi::WORKFLOW_VERIFIKATOR, false],
            ['registrar@kageo.id', DataKoleksi::WORKFLOW_REGISTRAR, false],
            ['superadmin@kageo.id', DataKoleksi::WORKFLOW_KURATOR, false],
        ];

        foreach ($cases as [$email, $status, $visible]) {
            $this->actingAs($this->seededUser($email));
            $record = $this->koleksi($status);

            $page = Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()]);

            $this->assertSame($visible, $page->instance()->canUpdateDraft(), "{$email} / {$status}");
            $visible
                ? $page->assertSee('Update Draft')
                : $page->assertDontSee('Update Draft');

            $record->forceDelete();
        }
    }

    public function test_update_draft_ditolak_di_server_bila_tidak_berhak(): void
    {
        $this->actingAs($this->seededUser('registrar@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_REGISTRAR);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->call('saveWithStatus', 'draft')
            ->assertForbidden();

        $this->assertSame(DataKoleksi::WORKFLOW_REGISTRAR, $record->refresh()->workflow_status);
    }

    public function test_data_entry_bisa_update_draft(): void
    {
        $this->actingAs($this->seededUser('dataentry@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_DRAFT);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->set('data.nama_koleksi', 'Fosil Diperbarui')
            ->call('saveWithStatus', 'draft')
            ->assertStatus(200);

        $record->refresh();
        $this->assertSame('Fosil Diperbarui', $record->nama_koleksi);
        $this->assertSame(DataKoleksi::WORKFLOW_DRAFT, $record->workflow_status);
    }

    public function test_registrar_edit_menerbitkan_nomor_bukan_teruskan_ke_kurator(): void
    {
        $this->actingAs($this->seededUser('registrar@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_REGISTRAR);

        $html = view('filament.components.wizard-submit', ['record' => $record])->render();
        $this->assertStringContainsString('Simpan &amp; Terbitkan Nomor Data', $html);
        $this->assertStringNotContainsString('Kurator', $html);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->callAction('simpanDanTerbitkanNomor', ['catatan' => 'disetujui']);

        $record->refresh();
        $this->assertSame(DataKoleksi::WORKFLOW_SELESAI, $record->workflow_status);
        $this->assertNotNull($record->no_registrasi);
        $this->assertSame('disetujui', $record->workflow_histories()->get()->last()->catatan);
    }

    public function test_administrator_edit_status_registrar_menerbitkan_nomor_bukan_teruskan_ke_kurator(): void
    {
        $this->actingAs($this->seededUser('admin@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_REGISTRAR);

        $html = view('filament.components.wizard-submit', ['record' => $record])->render();
        $this->assertStringContainsString('Simpan &amp; Terbitkan Nomor Data', $html);
        $this->assertStringNotContainsString('Kurator', $html);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->callAction('simpanDanTerbitkanNomor', ['catatan' => 'disetujui admin']);

        $record->refresh();
        $this->assertSame(DataKoleksi::WORKFLOW_SELESAI, $record->workflow_status);
        $this->assertNotNull($record->no_registrasi);
        $this->assertSame('disetujui admin', $record->workflow_histories()->get()->last()->catatan);
    }

    public function test_nup_bmn_terkunci_untuk_data_entry(): void
    {
        $this->actingAs($this->seededUser('dataentry@kageo.id'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_DRAFT);

        Livewire::test(EditDataKoleksi::class, ['record' => $record->getRouteKey()])
            ->assertFormFieldIsDisabled('nup_bmn')
            ->assertFormFieldDoesNotExist('catatan_workflow');
    }
}
