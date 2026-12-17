<?php

namespace App\Filament\Resources;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Filament\Resources\PaymentRefundResource\Pages;
use App\Models\CashAccount;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentRefundResource extends Resource
{
    protected static ?string $model = PaymentRefund::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Pengembalian Dana';

    protected static ?string $modelLabel = 'Pengembalian Dana';

    protected static ?string $pluralModelLabel = 'Pengembalian Dana';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Undo2;

    protected static ?int $navigationSort = 12;

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Proses Pengembalian Dana (Refund)')
                ->columns(2)
                ->schema([
                    Select::make('payment_id')
                        ->label('Transaksi Pembayaran')
                        ->options(fn (): array => Payment::query()
                            ->with('student')
                            ->whereIn('status', [PaymentStatus::Posted->value, PaymentStatus::PartiallyRefunded->value])
                            ->orderByDesc('paid_at')
                            ->get()
                            ->filter(fn (Payment $p): bool => bccomp($p->refundableRemainingAmount(), '0.00', 2) > 0)
                            ->mapWithKeys(fn (Payment $p): array => [
                                $p->id => "{$p->transaction_number} — {$p->student?->full_name} (Sisa: ".Formatters::rupiah($p->refundableRemainingAmount()).')',
                            ])
                            ->toArray())
                        ->searchable()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            $p = $state ? Payment::query()->find($state) : null;
                            if ($p) {
                                $set('cash_account_id', $p->cash_account_id);
                                $set('amount', $p->refundableRemainingAmount());
                            }
                        })
                        ->required(),
                    Select::make('cash_account_id')
                        ->label('Akun Kas Pengeluaran Refund')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal Refund (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->required(),
                    DatePicker::make('refund_date')
                        ->label('Tanggal Refund')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    Textarea::make('reason')
                        ->label('Alasan Pengembalian Dana')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['payment.student', 'cashAccount', 'approver']))
            ->emptyStateHeading('Belum ada pengembalian dana')
            ->columns([
                TextColumn::make('refund_number')->label('No. Refund')->searchable()->sortable(),
                TextColumn::make('refund_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('payment.transaction_number')->label('No. Transaksi')->searchable(),
                TextColumn::make('payment.student.full_name')->label('Siswa')->searchable(),
                TextColumn::make('cashAccount.name')->label('Akun Kas'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('reason')->label('Alasan')->wrap(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?RefundStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?RefundStatus $state): string => $state?->color() ?? 'gray'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentRefunds::route('/'),
            'create' => Pages\CreatePaymentRefund::route('/create'),
        ];
    }
}
