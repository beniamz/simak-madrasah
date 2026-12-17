<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\SchoolSetting;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function show(Request $request, Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $user = Auth::user();
        $isStaff = $user !== null && $user->hasAnyRole(UserRole::adminRoleNames());

        $payment->load(['student.activeEnrollment.schoolClass', 'academicYear', 'paymentMethod', 'cashAccount', 'allocations.invoice', 'receiver']);

        if ($isStaff && $request->boolean('reprint')) {
            $payment->increment('receipt_printed_count');
            $this->auditLogService->log(
                action: 'receipt_reprinted',
                description: "Mencetak ulang kuitansi {$payment->transaction_number}",
                auditable: $payment,
                actor: $user,
            );
        }

        return view('receipts.print', [
            'payment' => $payment,
            'school' => SchoolSetting::current(),
            'isReprint' => $payment->receipt_printed_count > 0,
            'isPortalView' => ! $isStaff,
        ]);
    }

    public function downloadPdf(Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        $user = Auth::user();
        $isStaff = $user !== null && $user->hasAnyRole(UserRole::adminRoleNames());

        $payment->load(['student.activeEnrollment.schoolClass', 'academicYear', 'paymentMethod', 'cashAccount', 'allocations.invoice', 'receiver']);

        if ($isStaff) {
            $payment->increment('receipt_printed_count');
        }

        $school = SchoolSetting::current();
        $logoBase64 = $this->resolveLogoBase64($school);

        $this->auditLogService->log(
            action: 'receipt_pdf_downloaded',
            description: "Mengunduh PDF kuitansi {$payment->transaction_number}",
            auditable: $payment,
            actor: $user,
        );

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'school' => $school,
            'logoBase64' => $logoBase64,
        ])->setPaper('a5', 'landscape');

        return $pdf->download("Kuitansi-{$payment->transaction_number}.pdf");
    }

    private function resolveLogoBase64(?SchoolSetting $school): ?string
    {
        if (! $school?->logo_path) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$school->logo_path);
        if (! is_file($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $data = file_get_contents($fullPath);

        return $data !== false ? "data:{$mime};base64,".base64_encode($data) : null;
    }
}
