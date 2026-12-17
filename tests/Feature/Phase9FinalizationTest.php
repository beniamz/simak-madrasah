<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\BackupDatabasePage;
use App\Models\BackupHistory;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class Phase9FinalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_production_defaults_without_dummy_transactional_data(): void
    {
        $this->seed();

        $this->assertDatabaseHas('roles', ['name' => UserRole::SuperAdmin->value]);
        $this->assertDatabaseHas('roles', ['name' => UserRole::Bendahara->value]);
        $this->assertDatabaseHas('payment_types', ['code' => 'SPP']);
        $this->assertDatabaseHas('cash_accounts', ['code' => 'KAS-TUNAI']);
        $this->assertDatabaseCount('school_settings', 1);
        $this->assertDatabaseHas('school_settings', ['school_name' => 'Madrasah SIMAK']);

        // Zero dummy student/transactional records seeded
        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, Expense::query()->count());
    }

    public function test_backup_service_creates_and_verifies_zip_sql_and_attachments(): void
    {
        $this->seed();

        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole(UserRole::SuperAdmin->value);

        Storage::disk('local')->put('attachments/nota-uji.txt', 'bukti-nota-simak');

        $backupService = app(BackupService::class);
        $history = $backupService->createBackup('full', $superAdmin);

        try {
            $this->assertSame('verified', $history->status);
            $this->assertNotNull($history->verified_at);
            $this->assertNotNull($history->checksum_sha256);
            $this->assertGreaterThan(0, $history->size_bytes);
            $this->assertTrue(Storage::disk('local')->exists($history->path));

            $zip = new ZipArchive;
            $opened = $zip->open(Storage::disk('local')->path($history->path));
            $this->assertTrue($opened === true);
            $this->assertNotFalse($zip->locateName('database/database.sql'));
            $this->assertNotFalse($zip->locateName('files/attachments/nota-uji.txt'));
            $sqlContent = (string) $zip->getFromName('database/database.sql');
            $zip->close();

            $this->assertStringContainsString('SIMAK MADRASAH Database Backup', $sqlContent);
            $this->assertStringContainsString('CREATE TABLE', $sqlContent);

            // Tampering fails SHA-256 verification
            file_put_contents(Storage::disk('local')->path($history->path), 'corrupted-data');
            $reverified = $backupService->verifyBackup($history->fresh(), $superAdmin);
            $this->assertSame('failed', $reverified->status);
            $this->assertNotNull($reverified->error_message);
        } finally {
            Storage::disk('local')->delete($history->path);
            Storage::disk('local')->delete('attachments/nota-uji.txt');
        }
    }

    public function test_backup_artisan_command_runs_and_creates_verified_backup(): void
    {
        $this->seed();

        $this->artisan('simak:backup', ['--type' => 'database'])
            ->assertSuccessful();

        $history = BackupHistory::query()->latest('id')->firstOrFail();

        try {
            $this->assertSame('verified', $history->status);
            $this->assertTrue(Storage::disk('local')->exists($history->path));
        } finally {
            Storage::disk('local')->delete($history->path);
        }
    }

    public function test_only_super_admin_can_access_backup_page_and_download_archives(): void
    {
        $this->seed();

        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole(UserRole::SuperAdmin->value);

        $bendahara = User::factory()->create(['is_active' => true]);
        $bendahara->assignRole(UserRole::Bendahara->value);

        $kepala = User::factory()->create(['is_active' => true]);
        $kepala->assignRole(UserRole::KepalaMadrasah->value);

        $guardian = User::factory()->create(['is_active' => true]);
        $guardian->assignRole(UserRole::OrangTua->value);

        $history = app(BackupService::class)->createBackup('database', $superAdmin);

        try {
            $this->actingAs($superAdmin);
            $this->assertTrue(BackupDatabasePage::canAccess());
            $this->get('/admin/backup-database-page')->assertOk();
            $this->get(route('admin.backups.download', $history))->assertOk();

            $this->actingAs($bendahara);
            $this->assertFalse(BackupDatabasePage::canAccess());
            $this->get('/admin/backup-database-page')->assertForbidden();
            $this->get(route('admin.backups.download', $history))->assertForbidden();

            $this->actingAs($kepala);
            $this->assertFalse(BackupDatabasePage::canAccess());
            $this->get(route('admin.backups.download', $history))->assertForbidden();

            $this->actingAs($guardian);
            $this->assertFalse(BackupDatabasePage::canAccess());
            $this->get(route('admin.backups.download', $history))->assertForbidden();
        } finally {
            Storage::disk('local')->delete($history->path);
        }
    }
}
