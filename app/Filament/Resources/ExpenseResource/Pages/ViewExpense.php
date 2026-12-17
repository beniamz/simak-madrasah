<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Enums\ExpenseStatus;
use App\Filament\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ViewExpense extends ViewRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('void')
                ->label('Batalkan Pengeluaran (Void)')
                ->icon(Lucide::RotateCcw)
                ->color('danger')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    /** @var Expense $record */
                    $record = $this->getRecord();

                    return $record->status === ExpenseStatus::Posted
                        && (Auth::user()?->can('void', $record) ?? false);
                })
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan Pembatalan (Wajib)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, ExpenseService $expenseService): void {
                    /** @var Expense $record */
                    $record = $this->getRecord();
                    try {
                        $expenseService->voidExpense($record, $data['reason']);
                        Notification::make()->title('Pengeluaran dibatalkan dan saldo kas dikoreksi')->success()->send();
                        $this->refreshFormData(['status', 'void_reason']);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
