<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserVerifyAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function actingWithPermissions(array $permissions): void
    {
        Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $user = User::factory()->create();
        $user->assignRole('Operator');
        $user->givePermissionTo($permissions);

        $this->actingAs($user);
    }

    public function test_verify_tersembunyi_tanpa_izin_edit_user(): void
    {
        $this->actingWithPermissions(['view_any_user']);
        $target = User::factory()->unverified()->create();

        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('verify', $target);

        $this->assertNull($target->fresh()->email_verified_at);
    }

    public function test_verify_bisa_dengan_izin_edit_user(): void
    {
        $this->actingWithPermissions(['view_any_user', 'update_user']);
        $target = User::factory()->unverified()->create();

        Livewire::test(ListUsers::class)
            ->callTableAction('verify', $target);

        $this->assertNotNull($target->fresh()->email_verified_at);
    }
}
