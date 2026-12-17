<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Enums\AdjustmentType;
use App\Enums\InvoiceStatus;
use App\Filament\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjust')
                ->label('Penyesuaian Tagihan')
                ->icon(Lucide::SlidersHorizontal)
                ->color('warning')
                ->visible(function (): bool {
                    /** @var Invoice $record */
                    $record = $this->getRecord();

                    return $record->status !== InvoiceStatus::Cancelled
                        && (Auth::user()?->can('adjust', $record) ?? false);
                })
                ->schema([
                    Select::make('adjustment_type')
                        ->label('Jenis Penyesuaian')
                        ->options(AdjustmentType::options())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->required()
                        ->helperText('Untuk koreksi pengurangan pilih Potongan, atau isi nilai negatif hanya pada mode Koreksi.'),
                    Textarea::make('reason')
                        ->label('Alasan Penyesuaian (Wajib)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, InvoiceService $invoiceService): void {
                    /** @var Invoice $record */
                    $record = $this->getRecord();

                    $invoiceService->applyAdjustment(
                        invoice: $record,
                        type: AdjustmentType::from($data['adjustment_type']),
                        amount: $data['amount'],
                        reason: $data['reason'],
                    );

                    $this->refreshFormData(['adjustment_amount', 'total_amount', 'remaining_amount', 'status']);

                    Notification::make()
                        ->title('Penyesuaian tagihan berhasil diterapkan')
                        ->success()
                        ->send();
                }),

            Action::make('cancel')
                ->label('Batalkan Tagihan')
                ->icon(Lucide::XCircle)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Batalkan Tagihan?')
                ->modalDescription('Hanya tagihan yang belum memiliki pembayaran yang dapat dibatalkan.')
                ->visible(function (): bool {
                    /** @var Invoice $record */
                    $record = $this->getRecord();

                    return $record->status !== InvoiceStatus::Cancelled
                        && bccomp((string) $record->paid_amount, '0.00', 2) === 0
                        && (Auth::user()?->can('cancel', $record) ?? false);
                })
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan Pembatalan (Wajib)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, InvoiceService $invoiceService): void {
                    /** @var Invoice $record */
                    $record = $this->getRecord();

                    $invoiceService->cancelInvoice($record, $data['reason']);

                    Notification::make()
                        ->title('Tagihan berhasil dibatalkan')
                        ->success()
                        ->send();
                }),
        ];
    }
}
