<?php

namespace Tests\Feature;

use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Kerangka tahapan di modal Timeline: siapa & kapan tiap tahapan diproses,
 * untuk berbagai jalur alur kerja (normal, langsung diteruskan, dikembalikan).
 */
class DataKoleksiWorkflowTimelineTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $name): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create(['name' => $name]);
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

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private function steps(DataKoleksi $record)
    {
        return collect($record->workflowTimeline()['steps'])->keyBy('label');
    }

    private function renderTimeline(DataKoleksi $record): string
    {
        return view('filament.data-koleksi.workflow-timeline', [
            'record' => $record,
            'timeline' => $record->workflowTimeline(),
        ])->render();
    }

    public function test_data_baru_berstatus_draft_hanya_entry_data_yang_berjalan(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_DRAFT);

        $steps = $this->steps($record);

        $this->assertSame('current', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['at']);
        $this->assertNull($steps['Entry Data']['done_at']);
        $this->assertNull($steps['Entry Data']['done_by']);

        foreach (['Kurasi', 'Verifikasi', 'Penetapan & Registrasi', 'Selesai'] as $label) {
            $this->assertSame('pending', $steps[$label]['state'], $label);
            $this->assertNull($steps[$label]['at'], $label);
            $this->assertNull($steps[$label]['done_at'], $label);
            $this->assertNull($steps[$label]['done_by'], $label);
        }

        $this->assertSame(0, $record->workflowTimeline()['progress']);
    }

    public function test_alur_normal_draft_ke_kurator_mencatat_pengirim_di_entry_data(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_DRAFT);
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_KURATOR, 'mohon dicek');

        $steps = $this->steps($record);

        $this->assertSame('done', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['done_at']);
        $this->assertSame('Dina Entry (Petugas Data Entry)', $steps['Entry Data']['done_by']);

        $this->assertSame('current', $steps['Kurasi']['state']);
        $this->assertNotNull($steps['Kurasi']['at']);
        $this->assertNull($steps['Kurasi']['done_by']);
        $this->assertSame('mohon dicek', $steps['Kurasi']['note']);
        $this->assertSame('Dina Entry (Petugas Data Entry)', $steps['Kurasi']['note_by']);
    }

    public function test_langsung_diteruskan_saat_dibuat_entry_data_tetap_mencatat_pembuat(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator', 'Kiki Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_VERIFIKATOR);

        $steps = $this->steps($record);

        $this->assertSame('done', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['at']);
        $this->assertNotNull($steps['Entry Data']['done_at']);
        $this->assertSame('Dina Entry (Petugas Data Entry)', $steps['Entry Data']['done_by']);

        // Tahapan berikutnya tidak ikut tergeser.
        $this->assertSame('done', $steps['Kurasi']['state']);
        $this->assertNotNull($steps['Kurasi']['at']);
        $this->assertSame('Kiki Kurator (Kurator)', $steps['Kurasi']['done_by']);
        $this->assertSame('current', $steps['Verifikasi']['state']);
        $this->assertNull($steps['Verifikasi']['done_by']);

        $html = $this->renderTimeline($record);
        $this->assertStringContainsString('oleh Dina Entry (Petugas Data Entry)', $html);
        $this->assertStringNotContainsString('tidak tercatat', $html);
    }

    public function test_dikembalikan_ke_draft_entry_data_tidak_memakai_jejak_putaran_lama(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator', 'Kiki Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_DRAFT, 'lengkapi foto');

        $steps = $this->steps($record);

        $this->assertSame('current', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['at']);
        $this->assertNull($steps['Entry Data']['done_at']);
        $this->assertNull($steps['Entry Data']['done_by']);
        $this->assertSame('lengkapi foto', $steps['Entry Data']['note']);
        $this->assertSame('revisit', $steps['Kurasi']['state']);
    }

    public function test_dikirim_ulang_setelah_dikembalikan_mencatat_pengirim_terbaru(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator', 'Kiki Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_DRAFT, 'lengkapi foto');

        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Doni Entry'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_KURATOR);

        $steps = $this->steps($record);

        $this->assertSame('done', $steps['Entry Data']['state']);
        $this->assertSame('Doni Entry (Petugas Data Entry)', $steps['Entry Data']['done_by']);
        $this->assertSame('current', $steps['Kurasi']['state']);
        $this->assertNull($steps['Kurasi']['done_by']);
    }

    public function test_dikembalikan_ke_kurator_tahapan_verifikasi_menjadi_pernah_dilalui(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator', 'Kiki Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_VERIFIKATOR);

        $this->actingAs($this->userWithRole('Verifikator', 'Vina Verifikator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR, 'ukuran salah');

        $steps = $this->steps($record);

        $this->assertSame('Dina Entry (Petugas Data Entry)', $steps['Entry Data']['done_by']);
        $this->assertSame('current', $steps['Kurasi']['state']);
        $this->assertNull($steps['Kurasi']['done_by']);
        $this->assertSame('ukuran salah', $steps['Kurasi']['return_note']);
        $this->assertSame('Vina Verifikator (Verifikator)', $steps['Kurasi']['return_by']);
        $this->assertSame('revisit', $steps['Verifikasi']['state']);
        $this->assertSame('Vina Verifikator (Verifikator)', $steps['Verifikasi']['done_by']);
    }

    public function test_alur_lengkap_sampai_selesai_semua_tahapan_tercatat(): void
    {
        $this->actingAs($this->userWithRole('Petugas Data Entry', 'Dina Entry'));
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $this->actingAs($this->userWithRole('Kurator', 'Kiki Kurator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_VERIFIKATOR);

        $this->actingAs($this->userWithRole('Verifikator', 'Vina Verifikator'));
        $record->moveWorkflowTo(DataKoleksi::WORKFLOW_REGISTRAR);

        $this->actingAs($this->userWithRole('Registrar', 'Rudi Registrar'));
        $record->terbitkanNomor('disetujui');

        $timeline = $record->workflowTimeline();
        $steps = collect($timeline['steps'])->keyBy('label');

        $this->assertSame(100, $timeline['progress']);
        $this->assertSame(
            [
                'Entry Data' => 'Dina Entry (Petugas Data Entry)',
                'Kurasi' => 'Kiki Kurator (Kurator)',
                'Verifikasi' => 'Vina Verifikator (Verifikator)',
                'Penetapan & Registrasi' => 'Rudi Registrar (Registrar)',
                'Selesai' => 'Rudi Registrar (Registrar)',
            ],
            $steps->map(fn (array $step) => $step['done_by'])->all(),
        );

        foreach ($steps as $label => $step) {
            $this->assertSame('done', $step['state'], $label);
            $this->assertNotNull($step['done_at'], $label);
        }

        // Tahapan terakhir tidak punya tanggal "masuk antrian".
        $this->assertNull($steps['Selesai']['at']);
    }

    public function test_pelaku_tanpa_akun_tidak_menampilkan_oleh(): void
    {
        // Mis. data hasil impor/seeder: tidak ada user yang login.
        $record = $this->koleksi(DataKoleksi::WORKFLOW_KURATOR);

        $steps = $this->steps($record);

        $this->assertSame('done', $steps['Entry Data']['state']);
        $this->assertNotNull($steps['Entry Data']['done_at']);
        $this->assertNull($steps['Entry Data']['done_by']);

        $html = $this->renderTimeline($record);
        $this->assertStringNotContainsString('oleh', $html);
    }
}
