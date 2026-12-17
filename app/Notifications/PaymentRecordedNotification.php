<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Support\Formatters;
use Illuminate\Notifications\Notification;

class PaymentRecordedNotification extends Notification
{
    public function __construct(private readonly Payment $payment) {}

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
        $studentName = $this->payment->student?->full_name ?? 'Siswa';
        $amountFormatted = Formatters::rupiah($this->payment->total_amount);
        $dateFormatted = Formatters::date($this->payment->payment_date);

        return [
            'category' => 'payment_recorded',
            'title' => "Pembayaran Diterima: {$this->payment->transaction_number}",
            'message' => "Pembayaran untuk {$studentName} sebesar {$amountFormatted} pada tanggal {$dateFormatted} telah tercatat. Kuitansi siap dilihat dan diunduh.",
            'payment_id' => $this->payment->getKey(),
            'transaction_number' => $this->payment->transaction_number,
            'student_id' => $this->payment->student_id,
            'student_name' => $studentName,
            'amount' => (string) $this->payment->total_amount,
            'payment_date' => $this->payment->payment_date?->toDateString(),
            'url' => route('portal.payments.show', $this->payment),
        ];
    }
}
