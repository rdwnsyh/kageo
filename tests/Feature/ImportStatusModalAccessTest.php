<?php

namespace Tests\Feature;

use App\Filament\Exports\DataKoleksiExporter;
use App\Filament\Imports\DataKoleksiImporter;
use App\Filament\Resources\DataKoleksiResource;
use App\Livewire\ImportStatusModal;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ImportStatusModalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_any_data::koleksi', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);
        $user->givePermissionTo('view_any_data::koleksi');

        return $user;
    }

    protected function makeImport(User $user, string $fileName): Import
    {
        return Import::create([
            'user_id' => $user->id,
            'file_name' => $fileName,
            'file_path' => 'imports/'.$fileName,
            'importer' => DataKoleksiImporter::class,
            'total_rows' => 1,
        ]);
    }

    protected function makeExport(User $user, string $fileName): Export
    {
        return Export::create([
            'user_id' => $user->id,
            'file_name' => $fileName,
            'file_disk' => 'local',
            'exporter' => DataKoleksiExporter::class,
            'total_rows' => 1,
        ]);
    }

    public function test_data_entry_sees_import_and_export_tabs_with_only_own_history(): void
    {
        $dataEntry = $this->makeUser('Data Entry');
        $other = $this->makeUser('Data Entry');

        $this->makeImport($dataEntry, 'milik-saya.csv');
        $this->makeImport($other, 'milik-orang-lain.csv');

        $this->actingAs($dataEntry);

        $this->assertTrue(DataKoleksiResource::canImportData());
        $this->assertTrue(DataKoleksiResource::canExportData());

        Livewire::test(ImportStatusModal::class)
            ->assertSet('activeTab', 'import')
            ->assertSee('Proses Impor (Upload)')
            ->assertSee('Proses Ekspor (Download)')
            ->assertSee('milik-saya.csv')
            ->assertDontSee('milik-orang-lain.csv');
    }

    public function test_user_without_import_access_only_sees_export_tab(): void
    {
        $kurator = $this->makeUser('Kurator');
        $other = $this->makeUser('Kurator');

        $this->makeExport($kurator, 'ekspor-saya.csv');
        $this->makeExport($other, 'ekspor-orang-lain.csv');

        $this->actingAs($kurator);

        $this->assertFalse(DataKoleksiResource::canImportData());

        Livewire::test(ImportStatusModal::class)
            ->assertSet('activeTab', 'export')
            ->assertDontSee('Proses Impor (Upload)')
            ->assertSee('Proses Ekspor (Download)')
            ->assertSee('ekspor-saya.csv')
            ->assertDontSee('ekspor-orang-lain.csv')
            ->call('setTab', 'import')
            ->assertSet('activeTab', 'export');
    }

    public function test_user_cannot_delete_history_owned_by_someone_else(): void
    {
        $dataEntry = $this->makeUser('Data Entry');
        $other = $this->makeUser('Data Entry');

        $foreignImport = $this->makeImport($other, 'milik-orang-lain.csv');

        $this->actingAs($dataEntry);

        Livewire::test(ImportStatusModal::class)
            ->call('promptDelete', $foreignImport->id, 'import', 'milik-orang-lain.csv')
            ->call('confirmDelete');

        $this->assertDatabaseHas('imports', ['id' => $foreignImport->id]);
    }
}
