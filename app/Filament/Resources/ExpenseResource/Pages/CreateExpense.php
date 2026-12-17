<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Resources\ExpenseResource;
use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $category = ExpenseCategory::query()->findOrFail($data['expense_category_id']);
        $cashAccount = CashAccount::query()->findOrFail($data['cash_account_id']);

        try {
            return app(ExpenseService::class)->createExpense(
                category: $category,
                cashAccount: $cashAccount,
                amount: $data['amount'],
                description: $data['description'],
                recipient: $data['recipient'],
                expenseDate: Carbon::parse($data['expense_date']),
                academicYearId: $data['academic_year_id'] ?? null,
                attachmentPath: $data['attachment_path'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            Notification::make()->title('Pengeluaran ditolak')->body($e->getMessage())->danger()->send();
            $this->halt();
            throw $e;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
