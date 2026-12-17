<?php

namespace App\Enums;

enum CashSourceType: string
{
    case StudentPayment = 'student_payment';
    case OtherIncome = 'other_income';
    case Expense = 'expense';
    case ExpenseVoidReversal = 'expense_void_reversal';
    case PaymentVoidReversal = 'payment_void_reversal';
    case Refund = 'refund';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function label(): string
    {
        return match ($this) {
            self::StudentPayment => 'Pembayaran Siswa',
            self::OtherIncome => 'Pemasukan Lainnya',
            self::Expense => 'Pengeluaran Madrasah',
            self::ExpenseVoidReversal => 'Koreksi Pembatalan Pengeluaran',
            self::PaymentVoidReversal => 'Koreksi Pembatalan Transaksi',
            self::Refund => 'Pengembalian Dana (Refund)',
            self::TransferIn => 'Mutasi Masuk',
            self::TransferOut => 'Mutasi Keluar',
        };
    }
}
