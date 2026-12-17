<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\Formatters;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentPaymentsWidget extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Payment::query()
                    ->with(['student', 'paymentMethod', 'receiver'])
                    ->where('status', '!=', PaymentStatus::Voided->value)
                    ->latest('payment_date')
                    ->latest('id')
                    ->limit(8),
            )
            ->heading('Transaksi Pembayaran Terbaru')
            ->description('8 transaksi pembayaran siswa terakhir yang berstatus sah.')
            ->emptyStateHeading('Belum ada transaksi pembayaran')
            ->paginated(false)
            ->columns([
                TextColumn::make('payment_date')
                    ->label('Tanggal')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('transaction_number')
                    ->label('No. Transaksi')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('student.full_name')
                    ->label('Siswa'),
                TextColumn::make('paymentMethod.name')
                    ->label('Metode'),
                TextColumn::make('total_amount')
                    ->label('Nominal')
                    ->alignRight()
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('receiver.name')
                    ->label('Petugas'),
            ]);
    }
}
