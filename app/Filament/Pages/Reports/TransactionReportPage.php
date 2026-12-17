<?php

namespace App\Filament\Pages\Reports;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PaymentMethod;
use App\Models\User;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Auth;

class TransactionReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Transaksi';

    protected static ?string $title = 'Laporan Transaksi Pembayaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ReceiptText;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return parent::canAccess()
            || (Auth::user()?->hasRole(UserRole::PetugasPembayaran->value) ?? false);
    }

    protected function reportType(): string
    {
        return 'transactions';
    }

    protected function defaultFilters(): array
    {
        return [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'include_void' => false,
        ];
    }

    protected function filterComponents(): array
    {
        return [
            DatePicker::make('start_date')
                ->label('Dari Tanggal')
                ->displayFormat('d-m-Y')
                ->live()
                ->required(),
            DatePicker::make('end_date')
                ->label('Sampai Tanggal')
                ->displayFormat('d-m-Y')
                ->live()
                ->required(),
            Select::make('payment_method_id')
                ->label('Metode Pembayaran')
                ->options(fn (): array => PaymentMethod::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Metode')
                ->live(),
            Select::make('received_by')
                ->label('Petugas Penerima')
                ->options(fn (): array => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', UserRole::adminRoleNames()))->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Petugas')
                ->live(),
            Select::make('academic_year_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Tahun Ajaran')
                ->live(),
            Toggle::make('include_void')
                ->label('Tampilkan Transaksi Void')
                ->live(),
        ];
    }
}
