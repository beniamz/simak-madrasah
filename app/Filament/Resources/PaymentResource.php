<?php

namespace App\Filament\Resources;

use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Riwayat Pembayaran';

    protected static ?string $modelLabel = 'Transaksi Pembayaran';

    protected static ?string $pluralModelLabel = 'Riwayat Pembayaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::History;

    protected static ?int $navigationSort = 8;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Transaksi Pembayaran')
                ->columns(3)
                ->schema([
                    TextEntry::make('transaction_number')->label('Nomor Transaksi')->badge()->color('primary'),
                    TextEntry::make('payment_date')->label('Tanggal Bayar')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (?PaymentStatus $state): string => $state?->label() ?? '-')
                        ->color(fn (?PaymentStatus $state): string => $state?->color() ?? 'gray'),
                    TextEntry::make('student.nis')->label('NIS'),
                    TextEntry::make('student.full_name')->label('Nama Siswa'),
                    TextEntry::make('academicYear.name')->label('Tahun Ajaran'),
                    TextEntry::make('paymentMethod.name')->label('Metode Pembayaran'),
                    TextEntry::make('cashAccount.name')->label('Akun Kas Penerima'),
                    TextEntry::make('reference_number')->label('Nomor Referensi')->default('-'),
                    TextEntry::make('total_amount')->label('Total Dibayar')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('refunded_amount')->label('Total Refund')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('receiver.name')->label('Petugas Penerima'),
                    TextEntry::make('payer_name')->label('Penyetor')->default('-'),
                    TextEntry::make('receipt_printed_count')->label('Jumlah Cetak Kuitansi'),
                    TextEntry::make('notes')->label('Catatan')->default('-')->columnSpanFull(),
                    TextEntry::make('void_reason')
                        ->label('Alasan Pembatalan (Void)')
                        ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Voided)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Alokasi ke Tagihan Siswa')
                ->schema([
                    RepeatableEntry::make('allocations')
                        ->label('')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('invoice.invoice_number')->label('No. Tagihan'),
                            TextEntry::make('invoice.title')->label('Judul Tagihan'),
                            TextEntry::make('allocated_amount')->label('Dialokasikan')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                            TextEntry::make('reversed_amount')->label('Dibalik / Refund')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['student', 'paymentMethod', 'cashAccount', 'receiver']))
            ->emptyStateHeading('Belum ada transaksi pembayaran')
            ->emptyStateDescription('Gunakan menu Transaksi Pembayaran untuk mencatat pembayaran siswa.')
            ->columns([
                TextColumn::make('transaction_number')
                    ->label('No. Transaksi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('payment_date')
                    ->label('Tanggal')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('student.full_name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('paymentMethod.name')
                    ->label('Metode'),
                TextColumn::make('cashAccount.name')
                    ->label('Akun Kas'),
                TextColumn::make('total_amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?PaymentStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?PaymentStatus $state): string => $state?->color() ?? 'gray'),
                TextColumn::make('receiver.name')
                    ->label('Petugas')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PaymentStatus::options()),
                SelectFilter::make('payment_method_id')
                    ->label('Metode Pembayaran')
                    ->relationship('paymentMethod', 'name'),
                SelectFilter::make('cash_account_id')
                    ->label('Akun Kas')
                    ->relationship('cashAccount', 'name'),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                Action::make('receipt')
                    ->label('Kuitansi')
                    ->icon(Lucide::Printer)
                    ->url(fn (Payment $record): string => route('payments.receipt.show', $record), shouldOpenInNewTab: true),
            ])
            ->defaultSort('paid_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}
