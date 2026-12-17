<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource;
use App\Models\CashAccount;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printReceipt')
                ->label('Cetak Kuitansi')
                ->icon(Lucide::Printer)
                ->color('primary')
                ->url(fn (): string => route('payments.receipt.show', $this->getRecord()), shouldOpenInNewTab: true),

            Action::make('downloadPdf')
                ->label('Unduh PDF')
                ->icon(Lucide::Download)
                ->color('info')
                ->url(fn (): string => route('payments.receipt.pdf', $this->getRecord()), shouldOpenInNewTab: true),

            Action::make('refund')
                ->label('Pengembalian Dana')
                ->icon(Lucide::Undo2)
                ->color('warning')
                ->visible(function (): bool {
                    /** @var Payment $record */
                    $record = $this->getRecord();

                    return bccomp($record->refundableRemainingAmount(), '0.00', 2) > 0
                        && (Auth::user()?->can('create', PaymentRefund::class) ?? false);
                })
                ->schema(function (): array {
                    /** @var Payment $record */
                    $record = $this->getRecord();

                    return [
                        Select::make('cash_account_id')
                            ->label('Sumber Kas Pengembalian')
                            ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                            ->default($record->cash_account_id)
                            ->required(),
                        TextInput::make('amount')
                            ->label('Nominal Refund (Maks: '.Formatters::rupiah($record->refundableRemainingAmount()).')')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->maxValue((float) $record->refundableRemainingAmount())
                            ->required(),
                        Textarea::make('reason')
                            ->label('Alasan Pengembalian Dana (Wajib)')
                            ->required()
                            ->rows(3),
                    ];
                })
                ->action(function (array $data, RefundService $refundService): void {
                    /** @var Payment $record */
                    $record = $this->getRecord();
                    try {
                        $cashAccount = CashAccount::query()->findOrFail($data['cash_account_id']);
                        $refund = $refundService->processRefund(
                            payment: $record,
                            cashAccount: $cashAccount,
                            amount: $data['amount'],
                            reason: $data['reason'],
                        );

                        Notification::make()
                            ->title("Refund {$refund->refund_number} berhasil diproses")
                            ->success()
                            ->send();

                        $this->refreshFormData(['refunded_amount', 'status']);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Refund gagal')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('void')
                ->label('Batalkan Transaksi (Void)')
                ->icon(Lucide::RotateCcw)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Batalkan Transaksi Pembayaran?')
                ->modalDescription('Tindakan ini akan membalik alokasi tagihan dan mencatat koreksi keluar pada buku kas.')
                ->visible(function (): bool {
                    /** @var Payment $record */
                    $record = $this->getRecord();

                    return $record->status === PaymentStatus::Posted
                        && bccomp((string) $record->refunded_amount, '0.00', 2) === 0
                        && (Auth::user()?->can('void', $record) ?? false);
                })
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan Pembatalan (Wajib)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, PaymentService $paymentService): void {
                    /** @var Payment $record */
                    $record = $this->getRecord();
                    try {
                        $paymentService->voidPayment($record, $data['reason']);
                        Notification::make()->title('Transaksi berhasil di-void dan kas dikoreksi')->success()->send();
                        $this->refreshFormData(['status', 'void_reason', 'voided_at']);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Pembatalan gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
