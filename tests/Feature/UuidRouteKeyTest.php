<?php

namespace Tests\Feature;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use App\Filament\Exports\UserExporter;
use App\Filament\Imports\DataKoleksiImporter;
use App\Filament\Pages\LaporanKoleksi;
use App\Filament\Resources\CustomActivitylogResource;
use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Resources\DataKoleksiResource\Pages\ListDataKoleksis;
use App\Filament\Resources\KelompokKoleksiResource;
use App\Filament\Resources\LoanResource;
use App\Filament\Resources\Shield\RoleResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\ViewStorageResource\Pages\ListViewStorages;
use App\Livewire\KoleksiPage;
use App\Models\Activity;
use App\Models\DataKoleksi;
use App\Models\Export;
use App\Models\Import;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Loan;
use App\Models\Role;
use App\Models\Storage;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\ShieldSeeder;
use Database\Seeders\TestingUserSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * URL publik dan panel admin memakai UUID, bukan ID auto-increment.
 */
class UuidRouteKeyTest extends TestCase
{
    use RefreshDatabase;

    private function kelompok(string $name = 'Batuan'): KelompokKoleksi
    {
        return KelompokKoleksi::create([
            'name' => $name,
            'kategori_bmn' => '13.02.05',
            'created_by' => 1,
            'updated_by' => 1,
        ]);
    }

    private function koleksi(?KelompokKoleksi $kelompok = null, string $nama = 'Fosil Test'): DataKoleksi
    {
        return DataKoleksi::create([
            'no_awal' => 'TEST001',
            'nama_koleksi' => $nama,
            'kode_koleksi' => 'BTN',
            'kelompok_koleksi_id' => ($kelompok ?? $this->kelompok())->id,
            'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
        ]);
    }

    private function peminjam(): User
    {
        Role::findOrCreate('Peminjam', 'web');

        return User::factory()->create()->assignRole('Peminjam');
    }

    private function loan(User $user): Loan
    {
        return Loan::create([
            'user_id' => $user->id,
            'number' => 'PJM-TEST-001',
            'loan_date' => now(),
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(8),
            'lokasi_peminjaman' => 'Bandung',
            'ktp' => 'ktp/a.jpg',
            'surat' => 'surat/a.pdf',
            'status' => 'Baru',
        ]);
    }

    public function test_model_otomatis_mendapat_uuid_sebagai_route_key(): void
    {
        $user = User::factory()->create();
        $records = [
            $user,
            $kelompok = $this->kelompok(),
            $this->koleksi($kelompok),
            $this->loan($user),
            Role::create(['name' => 'Tester', 'guard_name' => 'web']),
        ];

        foreach ($records as $record) {
            $this->assertTrue(Str::isUuid($record->uuid), $record::class.' tidak punya uuid');
            $this->assertSame('uuid', $record->getRouteKeyName());
            $this->assertSame($record->uuid, $record->getRouteKey());
            // Primary key tetap integer auto-increment untuk relasi.
            $this->assertIsInt($record->getKey());
        }

        $this->assertNotSame($records[1]->uuid, $this->kelompok('Fosil')->uuid);
    }

    public function test_uuid_tidak_berubah_saat_record_diupdate(): void
    {
        $koleksi = $this->koleksi();
        $uuid = $koleksi->uuid;

        $koleksi->update(['nama_koleksi' => 'Nama Baru']);

        $this->assertSame($uuid, $koleksi->fresh()->uuid);
    }

    public function test_scope_where_uuid_mengabaikan_nilai_bukan_uuid(): void
    {
        $koleksi = $this->koleksi();

        $this->assertTrue(DataKoleksi::whereUuid($koleksi->uuid)->first()->is($koleksi));
        $this->assertNull(DataKoleksi::whereUuid((string) $koleksi->id)->first());
        $this->assertNull(DataKoleksi::whereUuid("' OR 1=1 --")->first());
        $this->assertSame(1, DataKoleksi::whereUuid([$koleksi->uuid, 'bukan-uuid', 5])->count());
    }

    public function test_detail_koleksi_publik_diakses_dengan_uuid(): void
    {
        $koleksi = $this->koleksi(nama: 'Amonit Jurassic');

        $url = route('koleksi.show', ['uuid' => $koleksi->uuid]);
        $this->assertStringContainsString($koleksi->uuid, $url);

        $this->get($url)->assertOk()->assertSee('Amonit Jurassic');
    }

    public function test_detail_koleksi_publik_dengan_id_numerik_atau_sembarang_404(): void
    {
        $koleksi = $this->koleksi();

        $this->get('/koleksi/'.$koleksi->id)->assertNotFound();
        $this->get('/koleksi/bukan-uuid')->assertNotFound();
        $this->get('/koleksi/'.Str::uuid())->assertNotFound();
    }

    public function test_navigasi_prev_next_detail_koleksi_memakai_uuid(): void
    {
        $kelompok = $this->kelompok();
        $pertama = $this->koleksi($kelompok, 'Koleksi Pertama');
        $kedua = $this->koleksi($kelompok, 'Koleksi Kedua');
        $ketiga = $this->koleksi($kelompok, 'Koleksi Ketiga');

        $this->get(route('koleksi.show', ['uuid' => $kedua->uuid]))
            ->assertOk()
            ->assertSee('/koleksi/'.$pertama->uuid, false)
            ->assertSee('/koleksi/'.$ketiga->uuid, false)
            ->assertDontSee('/koleksi/'.$pertama->id.'"', false);
    }

    public function test_daftar_koleksi_menautkan_uuid_dan_filter_kelompok_memakai_uuid(): void
    {
        $batuan = $this->kelompok('Batuan');
        $fosil = $this->kelompok('Fosil');
        $koleksiBatuan = $this->koleksi($batuan, 'Granit Merapi');
        $this->koleksi($fosil, 'Trilobit Papua');

        $this->get(route('koleksi'))
            ->assertOk()
            ->assertSee('/koleksi/'.$koleksiBatuan->uuid, false)
            ->assertSee('value="'.$batuan->uuid.'"', false);

        Livewire::withQueryParams(['selected_kelompok_koleksi' => [$batuan->uuid]])
            ->test(KoleksiPage::class)
            ->assertSee('Granit Merapi')
            ->assertDontSee('Trilobit Papua');
    }

    public function test_filter_kelompok_dengan_nilai_tidak_valid_tidak_error(): void
    {
        $this->koleksi(nama: 'Granit Merapi');

        Livewire::withQueryParams(['selected_kelompok_koleksi' => ['1', 'bukan-uuid']])
            ->test(KoleksiPage::class)
            ->assertOk()
            ->assertDontSee('Granit Merapi');
    }

    public function test_halaman_kategori_menautkan_filter_dengan_uuid(): void
    {
        $kelompok = $this->kelompok();

        $this->get(route('categories'))
            ->assertOk()
            ->assertSee('selected_kelompok_koleksi[0]='.$kelompok->uuid, false);
    }

    public function test_detail_peminjaman_diakses_dengan_uuid_hanya_oleh_pemilik(): void
    {
        $pemilik = $this->peminjam();
        $loan = $this->loan($pemilik);

        $this->actingAs($pemilik)
            ->get(route('my-loans'))
            ->assertOk()
            ->assertSee(route('my-loans.show', $loan->uuid), false);

        $this->get(route('my-loans.show', $loan->uuid))->assertOk()->assertSee('PJM-TEST-001');
        $this->get('/my-loans/'.$loan->id)->assertNotFound();
        $this->get('/my-loans/bukan-uuid')->assertNotFound();

        $this->actingAs($this->peminjam())
            ->get(route('my-loans.show', $loan->uuid))
            ->assertNotFound();
    }

    public function test_tautan_verifikasi_email_memakai_uuid(): void
    {
        config(['app.base_path' => '']);
        URL::forceRootUrl(config('app.url'));

        $user = User::factory()->create(['type' => 'eksternal', 'email_verified_at' => null]);

        $url = (new class extends VerifyEmailNotification
        {
            public function url($notifiable): string
            {
                return $this->verificationUrl($notifiable);
            }
        })->url($user);

        $this->assertStringContainsString('/email/verify/'.$user->uuid.'/', $url);
        $this->assertStringNotContainsString('/email/verify/'.$user->id.'/', $url);

        $this->get($url)->assertRedirect(route('login'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    private function loginSuperAdmin(): User
    {
        $this->seed(ShieldSeeder::class);
        $this->seed(TestingUserSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'superadmin@kageo.id')->firstOrFail();
        $this->actingAs($admin);

        return $admin;
    }

    public function test_url_resource_filament_memakai_uuid_dan_menolak_id_numerik(): void
    {
        $this->loginSuperAdmin();

        $user = User::factory()->create();
        $koleksi = $this->koleksi();
        $loan = $this->loan($user);

        foreach ([
            [DataKoleksiResource::class, $koleksi],
            [LoanResource::class, $loan],
            [UserResource::class, $user],
        ] as [$resource, $record]) {
            $url = $resource::getUrl('view', ['record' => $record]);

            $this->assertStringEndsWith('/'.$record->uuid, $url);
            $this->assertTrue($resource::resolveRecordRouteBinding($record->uuid)->is($record));
            $this->assertThrows(
                fn () => $resource::resolveRecordRouteBinding((string) $record->id),
                ModelNotFoundException::class,
            );
        }
    }

    public function test_halaman_admin_view_dan_edit_bisa_dibuka_dengan_uuid(): void
    {
        $admin = $this->loginSuperAdmin();
        $koleksi = $this->koleksi();

        $this->get(DataKoleksiResource::getUrl('view', ['record' => $koleksi]))->assertOk();
        $this->get(DataKoleksiResource::getUrl('edit', ['record' => $koleksi]))->assertOk();
        $this->get(UserResource::getUrl('edit', ['record' => $admin]))->assertOk();
        $this->get('/admin/data-koleksi/'.$koleksi->id)->assertNotFound();

        $kelompok = KelompokKoleksi::findOrFail($koleksi->kelompok_koleksi_id);
        $this->get(KelompokKoleksiResource::getUrl('edit', ['record' => $kelompok]))->assertOk();

        $role = Role::where('name', 'Kurator')->firstOrFail();
        $this->get(RoleResource::getUrl('view', ['record' => $role]))->assertOk();
        $this->get(RoleResource::getUrl('edit', ['record' => $role]))->assertOk();

        $activity = Activity::latest('id')->firstOrFail();
        $activityUrl = CustomActivitylogResource::getUrl('view', ['record' => $activity]);
        $this->assertStringEndsWith('/'.$activity->uuid, $activityUrl);
        $this->get($activityUrl)->assertOk();
    }

    public function test_activity_log_memakai_uuid_dan_menautkan_subject_dengan_uuid(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $koleksi = $this->koleksi();

        /** @var Activity $activity */
        $activity = Activity::where('subject_type', DataKoleksi::class)
            ->where('subject_id', $koleksi->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue(Str::isUuid($activity->uuid));

        $url = CustomActivitylogResource::customGetResourceUrl($activity);
        $this->assertStringContainsString($koleksi->uuid, $url);
        $this->assertStringNotContainsString('/'.$koleksi->id, parse_url($url, PHP_URL_PATH));
    }

    public function test_filter_tabel_data_koleksi_memakai_uuid_kelompok_dan_jenis(): void
    {
        $this->loginSuperAdmin();

        $batuan = $this->kelompok('Batuan');
        $fosil = $this->kelompok('Fosil');
        $granit = $this->koleksi($batuan, 'Granit Merapi');
        $trilobit = $this->koleksi($fosil, 'Trilobit Papua');

        $jenis = JenisKoleksi::create(['nama_jenis_koleksi' => 'Beku', 'kelompok_koleksi_id' => $batuan->id]);
        $granit->update(['jenis_koleksi_id' => $jenis->id]);

        $page = Livewire::test(ListDataKoleksis::class);

        $this->assertArrayHasKey(
            $batuan->uuid,
            $page->instance()->getTable()->getFilter('kelompok_koleksi_id')->getOptions(),
        );

        $page->filterTable('kelompok_koleksi_id', $batuan->uuid)
            ->assertCanSeeTableRecords([$granit])
            ->assertCanNotSeeTableRecords([$trilobit])
            ->assertSet('tableFilters.kelompok_koleksi_id.value', $batuan->uuid);

        Livewire::test(ListDataKoleksis::class)
            ->filterTable('jenis_koleksi_id', $jenis->uuid)
            ->assertCanSeeTableRecords([$granit])
            ->assertCanNotSeeTableRecords([$trilobit]);

        // ID numerik lama di URL tidak lagi cocok dengan apa pun (dan tidak error).
        Livewire::test(ListDataKoleksis::class)
            ->filterTable('kelompok_koleksi_id', (string) $batuan->id)
            ->assertCanNotSeeTableRecords([$granit, $trilobit]);
    }

    public function test_filter_role_di_tabel_user_memakai_uuid(): void
    {
        $this->loginSuperAdmin();

        $kurator = Role::where('name', 'Kurator')->firstOrFail();
        $userKurator = User::factory()->create()->assignRole($kurator);
        $userLain = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->filterTable('roles', [$kurator->uuid])
            ->assertCanSeeTableRecords([$userKurator])
            ->assertCanNotSeeTableRecords([$userLain]);
    }

    public function test_filter_storage_dan_lantai_memakai_uuid(): void
    {
        $this->loginSuperAdmin();

        $storageA = Storage::create(['nama' => '1']);
        $storageB = Storage::create(['nama' => '2']);
        $lantaiA = Lantai::create(['storage_id' => $storageA->id, 'nama' => 'Lantai 1']);

        $diA = $this->koleksi(nama: 'Di Storage A');
        $diA->update(['ruang_penyimpanan' => 'Storage', 'storage_id' => $storageA->id, 'lantai_id' => $lantaiA->id]);
        $diB = $this->koleksi(nama: 'Di Storage B');
        $diB->update(['ruang_penyimpanan' => 'Storage', 'storage_id' => $storageB->id]);

        Livewire::test(ListViewStorages::class)
            ->filterTable('storage_filter', [
                'ruang_penyimpanan' => 'Storage',
                'storage_id' => $storageA->uuid,
                'lantai_id' => $lantaiA->uuid,
            ])
            ->assertCanSeeTableRecords([$diA])
            ->assertCanNotSeeTableRecords([$diB]);
    }

    public function test_filter_laporan_memakai_uuid_kelompok_dan_petugas(): void
    {
        $admin = $this->loginSuperAdmin();

        $batuan = $this->kelompok('Batuan');
        $fosil = $this->kelompok('Fosil');
        $this->koleksi($batuan);
        $this->koleksi($fosil)->forceFill(['created_by' => User::factory()->create()->id])->save();

        $laporan = fn (array $filters) => new class($filters)
        {
            use InteractsWithLaporanFilters;

            public function __construct(public ?array $filters) {}

            public function count(): int
            {
                return $this->laporanKoleksiQuery()->count();
            }
        };

        $this->assertSame(2, $laporan([])->count());
        $this->assertSame(1, $laporan(['kelompokKoleksiId' => $batuan->uuid])->count());
        $this->assertSame(1, $laporan(['userId' => $admin->uuid])->count());
        // Nilai yang tidak dikenal (mis. ID lama) tidak boleh diam-diam menampilkan semua data.
        $this->assertSame(0, $laporan(['kelompokKoleksiId' => (string) $batuan->id])->count());

        $options = Livewire::test(LaporanKoleksi::class)->instance()
            ->getFiltersForm()->getComponent('filters.kelompokKoleksiId')->getOptions();
        $this->assertArrayHasKey($batuan->uuid, $options);
    }

    public function test_link_unduh_ekspor_dan_impor_memakai_uuid(): void
    {
        $admin = $this->loginSuperAdmin();

        $export = app(\Filament\Actions\Exports\Models\Export::class);
        $this->assertInstanceOf(Export::class, $export);

        $export->forceFill([
            'user_id' => $admin->id,
            'exporter' => UserExporter::class,
            'file_disk' => 'local',
            'total_rows' => 0,
        ])->save();

        $import = app(\Filament\Actions\Imports\Models\Import::class);
        $this->assertInstanceOf(Import::class, $import);

        $import->forceFill([
            'user_id' => $admin->id,
            'importer' => DataKoleksiImporter::class,
            'file_name' => 'a.csv',
            'file_path' => 'a.csv',
            'total_rows' => 0,
        ])->save();

        $this->assertTrue(Str::isUuid($export->uuid));
        $this->assertStringContainsString(
            '/exports/'.$export->uuid.'/download',
            route('filament.exports.download', ['export' => $export, 'format' => 'csv']),
        );
        $this->assertStringContainsString(
            '/imports/'.$import->uuid.'/failed-rows/download',
            route('filament.imports.failed-rows.download', ['import' => $import]),
        );

        $this->get(route('filament.imports.failed-rows.download', ['import' => $import]))->assertOk();
        $this->get('/filament/imports/'.$import->id.'/failed-rows/download')->assertNotFound();
    }
}
