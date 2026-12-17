<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\SchoolSetting;
use App\Services\AuditLogService;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
class SchoolSettingPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Profil & Logo Madrasah';

    protected static ?string $title = 'Profil & Logo Madrasah';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::School;

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->hasRole(UserRole::SuperAdmin->value) || $user->can('ViewAny:SchoolSetting'));
    }

    public function mount(): void
    {
        $setting = SchoolSetting::query()->first();

        $this->form->fill($setting?->toArray() ?? [
            'school_name' => 'Madrasah Aliyah / Tsanawiyah',
            'bank_account_info' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Lembaga Madrasah')
                    ->description('Informasi ini digunakan secara otomatis pada dashboard, kuitansi pembayaran, laporan PDF, dan portal orang tua.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('school_name')
                            ->label('Nama Madrasah')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('foundation_name')
                            ->label('Nama Yayasan / Penyelenggara')
                            ->maxLength(255),
                        TextInput::make('npsn')
                            ->label('NPSN')
                            ->maxLength(30),
                        TextInput::make('nsm')
                            ->label('NSM')
                            ->maxLength(30),
                        TextInput::make('phone')
                            ->label('Nomor Telepon')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('Email Resmi')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('website')
                            ->label('Website')
                            ->url()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->label('Alamat Lengkap Madrasah')
                            ->rows(2)
                            ->columnSpanFull(),
                        FileUpload::make('logo_path')
                            ->label('Logo Madrasah')
                            ->disk('public')
                            ->directory('madrasah/logo')
                            ->image()
                            ->maxSize(2048)
                            ->imageEditor()
                            ->helperText('Format JPG/PNG maksimal 2 MB. Digunakan pada kop laporan dan kuitansi.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Pejabat Penanda Tangan Dokumen')
                    ->columns(2)
                    ->schema([
                        TextInput::make('principal_name')
                            ->label('Nama Kepala Madrasah')
                            ->maxLength(255),
                        TextInput::make('principal_nip')
                            ->label('NIP / NIY Kepala Madrasah')
                            ->maxLength(50),
                        TextInput::make('treasurer_name')
                            ->label('Nama Bendahara')
                            ->maxLength(255),
                        TextInput::make('treasurer_nip')
                            ->label('NIP / NIY Bendahara')
                            ->maxLength(50),
                    ]),

                Section::make('Informasi Rekening Pembayaran & Kuitansi')
                    ->schema([
                        Repeater::make('bank_account_info')
                            ->label('Daftar Rekening Resmi Madrasah')
                            ->schema([
                                TextInput::make('bank_name')
                                    ->label('Nama Bank')
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('account_number')
                                    ->label('Nomor Rekening')
                                    ->required()
                                    ->maxLength(60),
                                TextInput::make('account_holder')
                                    ->label('Atas Nama')
                                    ->required()
                                    ->maxLength(150),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel('Tambah Rekening'),

                        Textarea::make('receipt_footer_note')
                            ->label('Catatan Kaki Kuitansi')
                            ->placeholder('Contoh: Simpan bukti pembayaran ini sebagai tanda bukti yang sah.')
                            ->rows(2),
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
                            ->label('Simpan Profil Madrasah')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(AuditLogService $auditLogService): void
    {
        $state = $this->form->getState();

        $setting = SchoolSetting::query()->first();

        if ($setting) {
            $setting->update($state);
        } else {
            $setting = SchoolSetting::query()->create($state);
            $auditLogService->log(
                action: 'school_setting_created',
                description: "Membuat profil awal madrasah ({$setting->school_name})",
                auditable: $setting,
                newValues: $state,
            );
        }

        SchoolSetting::clearCache();

        Notification::make()
            ->title('Profil madrasah berhasil disimpan')
            ->success()
            ->send();
    }
}
