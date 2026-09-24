<?php

namespace Tests\Feature;

use App\Filament\Resources\PengembalianResource\Pages\CreatePengembalian;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PengembalianItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_yang_ditolak_tidak_masuk_form_pengembalian(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        foreach (['view_any_pengembalian', 'create_pengembalian'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['view_any_pengembalian', 'create_pengembalian']);
        $this->actingAs($admin);

        $kelompok = KelompokKoleksi::create(['name' => 'Moluska', 'kategori_bmn' => '13.02.05', 'created_by' => 1, 'updated_by' => 1]);
        $loan = Loan::create([
            'user_id' => User::factory()->create()->id,
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Lab ITB',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => 'Disetujui',
        ]);

        $items = [];
        foreach (['Disetujui', 'Ditolak', 'Disetujui'] as $i => $status) {
            $koleksi = DataKoleksi::create([
                'no_awal' => "TEST00{$i}",
                'nama_koleksi' => "Koleksi {$i}",
                'kode_koleksi' => 'MOL',
                'kelompok_koleksi_id' => $kelompok->id,
            ]);
            $items[$status][] = LoanItem::create([
                'loan_id' => $loan->id,
                'koleksi_id' => $koleksi->id,
                'nama_koleksi' => $koleksi->nama_koleksi,
                'jumlah' => 1,
                'gambar' => 'default.jpg',
                'status' => $status,
            ]);
        }

        $formItems = Livewire::test(CreatePengembalian::class)
            ->fillForm(['loan_id' => $loan->id])
            ->get('data.items');

        $loanItemIds = collect($formItems)->pluck('loan_item_id')->all();

        $this->assertEqualsCanonicalizing(
            collect($items['Disetujui'])->pluck('id')->all(),
            $loanItemIds,
        );
        $this->assertNotContains($items['Ditolak'][0]->id, $loanItemIds);
    }

    public function test_kondisi_hilang_dan_berkurang_mengatur_jumlah(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        foreach (['view_any_pengembalian', 'create_pengembalian'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['view_any_pengembalian', 'create_pengembalian']);
        $this->actingAs($admin);

        $kelompok = KelompokKoleksi::create(['name' => 'Moluska', 'kategori_bmn' => '13.02.05', 'created_by' => 1, 'updated_by' => 1]);
        $loan = Loan::create([
            'user_id' => User::factory()->create()->id,
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Lab ITB',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => 'Disetujui',
        ]);
        $koleksi = DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => 'Koleksi 1',
            'kode_koleksi' => 'MOL',
            'kelompok_koleksi_id' => $kelompok->id,
        ]);
        LoanItem::create([
            'loan_id' => $loan->id,
            'koleksi_id' => $koleksi->id,
            'nama_koleksi' => $koleksi->nama_koleksi,
            'jumlah' => 5,
            'gambar' => 'default.jpg',
            'status' => 'Disetujui',
        ]);

        $component = Livewire::test(CreatePengembalian::class)->fillForm(['loan_id' => $loan->id]);
        $key = array_key_first($component->get('data.items'));

        $component->set("data.items.{$key}.kondisi", 'Hilang');
        $this->assertSame(0, $component->get("data.items.{$key}.jumlah"));

        $component->set("data.items.{$key}.kondisi", 'Baik');
        $this->assertSame(5, $component->get("data.items.{$key}.jumlah"));

        $component->set("data.items.{$key}.kondisi", 'Berkurang')
            ->set("data.items.{$key}.jumlah", 3);
        $this->assertSame(3, $component->get("data.items.{$key}.jumlah"));
    }
}
