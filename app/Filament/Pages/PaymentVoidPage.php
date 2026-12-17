<?php

namespace App\Filament\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PaymentVoidPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Pembatalan & Koreksi Transaksi';

    protected static ?string $title = 'Pembatalan & Koreksi Transaksi';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::RotateCcw;

    protected static ?int $navigationSort = 11;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('void', new Payment);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Payment::query()->with(['student', 'paymentMethod', 'voider']))
            ->emptyStateHeading('Belum ada transaksi')
            ->columns([
                TextColumn::make('transaction_number')->label('No. Transaksi')->searchable()->sortable(),
                TextColumn::make('payment_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('student.full_name')->label('Siswa')->searchable(),
                TextColumn::make('total_amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?PaymentStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?PaymentStatus $state): string => $state?->color() ?? 'gray'),
                TextColumn::make('void_reason')->label('Alasan Void')->default('-')->wrap(),
                TextColumn::make('voider.name')->label('Dibatalkan Oleh')->default('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PaymentStatus::options())
                    ->default(PaymentStatus::Voided->value),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
                Action::make('void')
                    ->label('Void Transaksi')
                    ->icon(Lucide::RotateCcw)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Posted && bccomp((string) $record->refunded_amount, '0.00', 2) === 0)
                    ->schema([
                        Textarea::make('reason')
                            ->label('Alasan Pembatalan (Wajib)')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Payment $record, array $data, PaymentService $paymentService): void {
                        try {
                            $paymentService->voidPayment($record, $data['reason']);
                            Notification::make()->title("Transaksi {$record->transaction_number} berhasil dibatalkan")->success()->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->defaultSort('paid_at', 'desc');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
