<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * @property-read Schema $form
 */
class SystemSettingPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Sistem & Format Nomor';

    protected static ?string $title = 'Pengaturan Sistem & Format Nomor';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Settings2;

    protected static ?int $navigationSort = 3;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->hasRole(UserRole::SuperAdmin->value) || $user->can('ViewAny:SystemSetting'));
    }

    public function mount(): void
    {
        $this->form->fill([
            'trx_prefix' => SystemSetting::getValue('transaction_format', 'trx_prefix', 'TRX'),
            'inv_prefix' => SystemSetting::getValue('transaction_format', 'inv_prefix', 'INV'),
            'exp_prefix' => SystemSetting::getValue('transaction_format', 'exp_prefix', 'EXP'),
            'rfd_prefix' => SystemSetting::getValue('transaction_format', 'rfd_prefix', 'RFD'),
            'due_reminder_days' => SystemSetting::getValue('notification', 'due_reminder_days', 7),
            'notify_parent_on_payment' => (bool) SystemSetting::getValue('notification', 'notify_parent_on_payment', true),
            'notify_parent_on_invoice' => (bool) SystemSetting::getValue('notification', 'notify_parent_on_invoice', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Format Nomor Transaksi & Dokumen')
                    ->description('Prefix kode unik untuk penomoran otomatis berbasis tanggal (contoh: TRX-20261217-0001).')
                    ->columns(2)
                    ->schema([
                        TextInput::make('trx_prefix')
                            ->label('Prefix Pembayaran Siswa')
                            ->required()
                            ->alphaDash()
                            ->maxLength(10),
                        TextInput::make('inv_prefix')
                            ->label('Prefix Tagihan / Invoice')
                            ->required()
                            ->alphaDash()
                            ->maxLength(10),
                        TextInput::make('exp_prefix')
                            ->label('Prefix Pengeluaran')
                            ->required()
                            ->alphaDash()
                            ->maxLength(10),
                        TextInput::make('rfd_prefix')
                            ->label('Prefix Pengembalian Dana')
                            ->required()
                            ->alphaDash()
                            ->maxLength(10),
                    ]),

                Section::make('Pengaturan Notifikasi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('due_reminder_days')
                            ->label('Pengingat Jatuh Tempo (Hari Sebelumnya)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(30)
                            ->required(),
                        Toggle::make('notify_parent_on_payment')
                            ->label('Kirim Notifikasi Portal Saat Pembayaran Dicatat')
                            ->inline(false),
                        Toggle::make('notify_parent_on_invoice')
                            ->label('Kirim Notifikasi Portal Saat Tagihan Baru Terbit')
                            ->inline(false),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Simpan Pengaturan Sistem')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(AuditLogService $auditLogService): void
    {
        $state = $this->form->getState();

        SystemSetting::setValue('transaction_format', 'trx_prefix', strtoupper((string) $state['trx_prefix']), 'Prefix transaksi pembayaran');
        SystemSetting::setValue('transaction_format', 'inv_prefix', strtoupper((string) $state['inv_prefix']), 'Prefix invoice tagihan');
        SystemSetting::setValue('transaction_format', 'exp_prefix', strtoupper((string) $state['exp_prefix']), 'Prefix pengeluaran');
        SystemSetting::setValue('transaction_format', 'rfd_prefix', strtoupper((string) $state['rfd_prefix']), 'Prefix refund');
        SystemSetting::setValue('notification', 'due_reminder_days', (int) $state['due_reminder_days'], 'Hari pengingat jatuh tempo');
        SystemSetting::setValue('notification', 'notify_parent_on_payment', (bool) $state['notify_parent_on_payment'], 'Notifikasi pembayaran');
        SystemSetting::setValue('notification', 'notify_parent_on_invoice', (bool) $state['notify_parent_on_invoice'], 'Notifikasi tagihan baru');

        $auditLogService->log(
            action: 'system_setting_updated',
            description: 'Memperbarui pengaturan format nomor transaksi dan notifikasi sistem',
            newValues: $state,
        );

        Notification::make()
            ->title('Pengaturan sistem berhasil disimpan')
            ->success()
            ->send();
    }
}
