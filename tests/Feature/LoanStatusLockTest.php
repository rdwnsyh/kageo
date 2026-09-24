<?php

namespace Tests\Feature;

use App\Filament\Resources\LoanResource;
use App\Filament\Resources\LoanResource\Pages\EditLoan;
use App\Filament\Resources\LoanResource\Pages\ListLoans;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LoanStatusLockTest extends TestCase
{
    use RefreshDatabase;

    protected function makeLoan(string $status): Loan
    {
        return Loan::create([
            'user_id' => User::factory()->create()->id,
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Lab ITB',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => $status,
        ]);
    }

    protected function actingAsAdmin(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        foreach (['view_any_loan', 'update_loan'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $user = User::factory()->create();
        $user->assignRole('Admin');
        $user->givePermissionTo(['view_any_loan', 'update_loan']);

        $this->actingAs($user);
    }

    public static function lockedStatuses(): array
    {
        return [['Disetujui'], ['Ditolak'], ['Dikembalikan']];
    }

    #[DataProvider('lockedStatuses')]
    public function test_status_final_tidak_dapat_diubah(string $status): void
    {
        $loan = $this->makeLoan($status);

        $this->expectException(\LogicException::class);
        $loan->update(['status' => 'Baru']);
    }

    public function test_pengembalian_tetap_bisa_mengubah_disetujui_ke_dikembalikan(): void
    {
        $loan = $this->makeLoan('Disetujui');

        $loan->update(['status' => 'Dikembalikan']);

        $this->assertSame('Dikembalikan', $loan->fresh()->status);
    }

    public function test_field_lain_pada_loan_final_tetap_bisa_diubah(): void
    {
        $loan = $this->makeLoan('Ditolak');

        $loan->update(['notes' => 'Surat tidak lengkap']);

        $this->assertSame('Surat tidak lengkap', $loan->fresh()->notes);
    }

    public static function editableStatuses(): array
    {
        return [['Baru'], ['Diproses']];
    }

    #[DataProvider('editableStatuses')]
    public function test_peminjaman_belum_final_bisa_diedit(string $status): void
    {
        $this->actingAsAdmin();
        $loan = $this->makeLoan($status);

        Livewire::test(ListLoans::class)->assertTableActionVisible('edit', $loan);
        Livewire::test(EditLoan::class, ['record' => $loan->getRouteKey()])->assertNoRedirect();
    }

    #[DataProvider('lockedStatuses')]
    public function test_peminjaman_final_tidak_bisa_diedit(string $status): void
    {
        $this->actingAsAdmin();
        $loan = $this->makeLoan($status);

        Livewire::test(ListLoans::class)->assertTableActionHidden('edit', $loan);
        Livewire::test(EditLoan::class, ['record' => $loan->getRouteKey()])
            ->assertRedirect(LoanResource::getUrl('index'));
    }

    public function test_kolom_status_tampil_tanpa_aksi_ubah_status(): void
    {
        $this->actingAsAdmin();
        $loan = $this->makeLoan('Baru');

        Livewire::test(ListLoans::class)
            ->assertTableColumnExists('status')
            ->assertTableColumnStateSet('status', 'Baru', $loan)
            ->assertTableActionDoesNotExist('changeStatus');
    }

    public function test_tab_status_memfilter_daftar_peminjaman(): void
    {
        $this->actingAsAdmin();
        $baru = $this->makeLoan('Baru');
        $disetujui = $this->makeLoan('Disetujui');
        $ditolak = $this->makeLoan('Ditolak');

        Livewire::test(ListLoans::class)
            ->assertCanSeeTableRecords([$baru, $disetujui, $ditolak])
            ->set('activeTab', 'disetujui')
            ->assertCanSeeTableRecords([$disetujui])
            ->assertCanNotSeeTableRecords([$baru, $ditolak])
            ->set('activeTab', 'ditolak')
            ->assertCanSeeTableRecords([$ditolak])
            ->assertCanNotSeeTableRecords([$baru, $disetujui]);
    }

    public function test_ubah_status_hanya_untuk_role_dengan_izin_update_loan(): void
    {
        Role::firstOrCreate(['name' => 'Pemantau', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_any_loan', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Pemantau');
        $user->givePermissionTo('view_any_loan');
        $this->actingAs($user);

        $loan = $this->makeLoan('Baru');

        $this->assertSame('Baru', $loan->fresh()->status);
        $this->assertFalse(LoanResource::canChangeStatus($loan));
    }
}
