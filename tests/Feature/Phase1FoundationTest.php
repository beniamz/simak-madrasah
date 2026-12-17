<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Services\AuditLogService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_public_and_login_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('SIMAK MADRASAH');
        $this->get('/admin/login')->assertOk();
        $this->get('/portal/login')->assertOk()->assertSee('Portal Orang Tua');
    }

    public function test_super_admin_can_access_admin_dashboard_and_core_pages(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Utama');

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/school-setting-page')->assertOk();
        $this->actingAs($admin)->get('/admin/system-setting-page')->assertOk();
    }

    public function test_orang_tua_cannot_access_admin_panel(): void
    {
        $guardian = User::factory()->create();
        $guardian->assignRole(UserRole::OrangTua->value);

        $this->actingAs($guardian)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_staff_cannot_access_parent_portal_without_guardian_role(): void
    {
        $treasurer = User::factory()->create();
        $treasurer->assignRole(UserRole::Bendahara->value);

        $this->actingAs($treasurer)
            ->get('/portal')
            ->assertForbidden();
    }

    public function test_orang_tua_can_login_and_access_parent_portal(): void
    {
        $guardian = User::factory()->create([
            'email' => 'wali@madrasah.test',
            'password' => Hash::make('SecretPass123!'),
            'is_active' => true,
        ]);
        $guardian->assignRole(UserRole::OrangTua->value);

        $response = $this->post('/portal/login', [
            'email' => 'wali@madrasah.test',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($guardian);

        $this->get('/portal')
            ->assertOk()
            ->assertSee($guardian->name);
    }

    public function test_inactive_user_cannot_login_or_access_protected_routes(): void
    {
        $inactiveGuardian = User::factory()->inactive()->create([
            'email' => 'nonaktif@madrasah.test',
            'password' => Hash::make('SecretPass123!'),
        ]);
        $inactiveGuardian->assignRole(UserRole::OrangTua->value);

        $this->post('/portal/login', [
            'email' => 'nonaktif@madrasah.test',
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $inactiveStaff = User::factory()->inactive()->create();
        $inactiveStaff->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($inactiveStaff)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_petugas_and_kepala_madrasah_cannot_access_system_or_user_administration(): void
    {
        $petugas = User::factory()->create();
        $petugas->assignRole(UserRole::PetugasPembayaran->value);

        $this->actingAs($petugas)->get('/admin')->assertOk();
        $this->actingAs($petugas)->get('/admin/users')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/school-setting-page')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/system-setting-page')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/audit-logs')->assertForbidden();

        $kepala = User::factory()->create();
        $kepala->assignRole(UserRole::KepalaMadrasah->value);

        $this->actingAs($kepala)->get('/admin')->assertOk();
        $this->actingAs($kepala)->get('/admin/users')->assertForbidden();
        $this->actingAs($kepala)->get('/admin/system-setting-page')->assertForbidden();
    }

    public function test_audit_log_service_redacts_secrets_and_persists_records(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::SuperAdmin->value);

        $service = app(AuditLogService::class);
        $log = $service->log(
            action: 'test_action',
            description: 'Uji penyaringan data sensitif',
            auditable: $admin,
            oldValues: ['password' => 'rahasia123', 'name' => 'Lama'],
            newValues: ['password' => 'rahasia456', 'name' => 'Baru'],
            actor: $admin,
        );

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'action' => 'test_action',
            'user_id' => $admin->id,
        ]);

        $fresh = AuditLog::query()->findOrFail($log->id);
        $this->assertSame('[DIRAHASIAKAN]', $fresh->old_values['password']);
        $this->assertSame('[DIRAHASIAKAN]', $fresh->new_values['password']);
        $this->assertSame('Baru', $fresh->new_values['name']);
    }

    public function test_super_admin_cannot_delete_self_or_core_roles(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::SuperAdmin->value);

        $this->assertFalse($admin->can('delete', $admin));

        $coreRole = Role::query()->where('name', UserRole::Bendahara->value)->firstOrFail();
        $this->assertFalse($admin->can('delete', $coreRole));
    }

    public function test_school_setting_caches_and_refreshes_on_update(): void
    {
        config(['cache.default' => 'database']);

        $setting = SchoolSetting::query()->create([
            'school_name' => 'MA Negeri Contoh',
        ]);

        $this->assertSame('MA Negeri Contoh', SchoolSetting::current()?->school_name);
        $this->assertSame('MA Negeri Contoh', SchoolSetting::current()?->school_name);

        $setting->update(['school_name' => 'MA Terpadu Baru']);

        $this->assertSame('MA Terpadu Baru', SchoolSetting::current()?->school_name);
    }
}
