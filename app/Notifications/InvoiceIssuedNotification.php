<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Support\Formatters;
use Illuminate\Notifications\Notification;

class InvoiceIssuedNotification extends Notification
{
    public function __construct(private readonly Invoice $invoice) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $studentName = $this->invoice->student?->full_name ?? 'Siswa';
        $amountFormatted = Formatters::rupiah($this->invoice->total_amount);
        $dueDateFormatted = Formatters::date($this->invoice->due_date);

        return [
            'category' => 'invoice_issued',
            'title' => "Tagihan Baru: {$this->invoice->title}",
            'message' => "Tagihan {$this->invoice->invoice_number} untuk {$studentName} sebesar {$amountFormatted} telah diterbitkan. Jatuh tempo: {$dueDateFormatted}.",
            'invoice_id' => $this->invoice->getKey(),
            'invoice_number' => $this->invoice->invoice_number,
            'student_id' => $this->invoice->student_id,
            'student_name' => $studentName,
            'amount' => (string) $this->invoice->total_amount,
            'due_date' => $this->invoice->due_date?->toDateString(),
            'url' => route('portal.invoices.show', $this->invoice),
        ];
    }
}
