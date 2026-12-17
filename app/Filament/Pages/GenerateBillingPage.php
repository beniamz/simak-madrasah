<?php

namespace App\Filament\Pages;

use App\Enums\StudentStatus;
use App\Filament\Support\BillingGuideCard;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\BillingService;
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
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
class GenerateBillingPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Generate Tagihan';

    protected static ?string $title = 'Generate Tagihan Massal & Terjadwal';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::FilePlus2;

    protected static ?int $navigationSort = 5;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->can('create', Invoice::class) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'academic_year_id' => AcademicYear::active()?->getKey(),
            'scope' => 'all_active',
            'period_mode' => 'monthly',
            'period_month' => (int) now()->month,
            'period_year' => (int) now()->year,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                BillingGuideCard::make('generate'),
                Section::make('Parameter Generate Tagihan')
                    ->description('Sistem otomatis menggunakan tarif berlaku serta mencegah duplikasi tagihan pada periode dan jenis kewajiban yang sama.')
                    ->columns(2)
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                            ->required(),
                        Select::make('payment_type_id')
                            ->label('Jenis Pembayaran')
                            ->options(fn (): array => PaymentType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray())
                            ->searchable()
                            ->required(),
                        Select::make('scope')
                            ->label('Target Siswa')
                            ->options([
                                'all_active' => 'Seluruh Siswa Aktif',
                                'by_class' => 'Berdasarkan Kelas',
                                'selected_students' => 'Siswa Tertentu',
                            ])
                            ->reactive()
                            ->required(),
                        Select::make('class_id')
                            ->label('Pilih Kelas')
                            ->options(fn (): array => SchoolClass::query()->where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                            ->searchable()
                            ->visible(fn (callable $get): bool => $get('scope') === 'by_class')
                            ->required(fn (callable $get): bool => $get('scope') === 'by_class'),
                        Select::make('student_ids')
                            ->label('Pilih Siswa')
                            ->options(fn (): array => Student::query()
                                ->where('status', StudentStatus::Active->value)
                                ->orderBy('full_name')
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->nis} — {$s->full_name}"])
                                ->toArray())
                            ->multiple()
                            ->searchable()
                            ->visible(fn (callable $get): bool => $get('scope') === 'selected_students')
                            ->required(fn (callable $get): bool => $get('scope') === 'selected_students')
                            ->columnSpanFull(),
                        Select::make('period_mode')
                            ->label('Periode Tagihan')
                            ->options([
                                'monthly' => 'Bulanan',
                                'yearly' => 'Tahunan',
                                'one_time' => 'Sekali Bayar / Khusus',
                            ])
                            ->reactive()
                            ->required(),
                        Select::make('period_month')
                            ->label('Bulan')
                            ->options([
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                            ])
                            ->visible(fn (callable $get): bool => $get('period_mode') === 'monthly')
                            ->required(fn (callable $get): bool => $get('period_mode') === 'monthly'),
                        TextInput::make('period_year')
                            ->label('Tahun Periode')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2100)
                            ->visible(fn (callable $get): bool => $get('period_mode') === 'monthly')
                            ->required(fn (callable $get): bool => $get('period_mode') === 'monthly'),
                        TextInput::make('period_label')
                            ->label('Label Periode Kustom (Opsional)')
                            ->placeholder('Otomatis jika dikosongkan')
                            ->maxLength(100),
                        DatePicker::make('issue_date')
                            ->label('Tanggal Tagihan')
                            ->displayFormat('d-m-Y')
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Tanggal Jatuh Tempo')
                            ->displayFormat('d-m-Y')
                            ->afterOrEqual('issue_date')
                            ->required(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('generate')
                ->footer([
                    Actions::make([
                        Action::make('generate')
                            ->label('Proses Generate Tagihan')
                            ->icon(Lucide::FilePlus2)
                            ->requiresConfirmation()
                            ->modalHeading('Konfirmasi Generate Tagihan')
                            ->modalDescription('Tagihan baru akan diterbitkan sesuai tarif aktif dan melewati siswa yang sudah memiliki tagihan untuk periode tersebut.')
                            ->submit('generate'),
                    ]),
                ]),
        ]);
    }

    public function generate(BillingService $billingService): void
    {
        $state = $this->form->getState();

        $academicYear = AcademicYear::query()->findOrFail($state['academic_year_id']);
        $paymentType = PaymentType::query()->findOrFail($state['payment_type_id']);

        $result = $billingService->generate($academicYear, $paymentType, [
            'scope' => $state['scope'],
            'class_id' => $state['class_id'] ?? null,
            'student_ids' => $state['student_ids'] ?? [],
            'period_mode' => $state['period_mode'],
            'period_month' => $state['period_month'] ?? null,
            'period_year' => $state['period_year'] ?? null,
            'period_label' => $state['period_label'] ?? null,
            'issue_date' => Carbon::parse($state['issue_date']),
            'due_date' => Carbon::parse($state['due_date']),
        ]);

        Notification::make()
            ->title("Generate selesai: {$result['created_count']} tagihan diterbitkan")
            ->body("Duplikat dilewati: {$result['skipped_duplicate_count']} • Tanpa tarif aktif: {$result['skipped_no_rule_count']}")
            ->color($result['created_count'] > 0 ? 'success' : 'warning')
            ->send();
    }
}
