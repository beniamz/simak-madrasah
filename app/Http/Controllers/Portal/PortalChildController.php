<?php

namespace App\Http\Controllers\Portal;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolSetting;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalChildController extends Controller
{
    public function __construct(private readonly ParentPortalService $portalService) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $students = $this->portalService->getAccessibleStudents($user);
        $selectedStudentId = $request->filled('student_id') ? $request->integer('student_id') : null;
        $selectedStudent = $this->portalService->resolveSelectedStudent($user, $selectedStudentId);

        $childFinancials = null;
        $recentInvoices = collect();
        $recentPayments = collect();

        if ($selectedStudent) {
            Gate::authorize('view', $selectedStudent);

            $invoiceSummary = Invoice::query()
                ->where('student_id', $selectedStudent->getKey())
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->selectRaw('COALESCE(SUM(total_amount), 0) as total_billed')
                ->selectRaw('COALESCE(SUM(paid_amount), 0) as total_paid')
                ->selectRaw('COALESCE(SUM(remaining_amount), 0) as total_remaining')
                ->first();

            $unpaidCount = Invoice::query()
                ->where('student_id', $selectedStudent->getKey())
                ->unsettled()
                ->count();

            $overdueCount = Invoice::query()
                ->where('student_id', $selectedStudent->getKey())
                ->unsettled()
                ->whereDate('due_date', '<', today())
                ->count();

            $childFinancials = [
                'total_billed' => number_format((float) ($invoiceSummary->total_billed ?? 0), 2, '.', ''),
                'total_paid' => number_format((float) ($invoiceSummary->total_paid ?? 0), 2, '.', ''),
                'total_remaining' => number_format((float) ($invoiceSummary->total_remaining ?? 0), 2, '.', ''),
                'unpaid_count' => $unpaidCount,
                'overdue_count' => $overdueCount,
                'payment_count' => Payment::query()
                    ->where('student_id', $selectedStudent->getKey())
                    ->where('status', PaymentStatus::Posted->value)
                    ->count(),
            ];

            $recentInvoices = Invoice::query()
                ->with(['academicYear', 'items.paymentType'])
                ->where('student_id', $selectedStudent->getKey())
                ->latest('issue_date')
                ->latest('id')
                ->limit(10)
                ->get();

            $recentPayments = Payment::query()
                ->with(['paymentMethod', 'allocations.invoice'])
                ->where('student_id', $selectedStudent->getKey())
                ->latest('payment_date')
                ->latest('id')
                ->limit(10)
                ->get();
        }

        return view('portal.children.index', [
            'user' => $user,
            'school' => SchoolSetting::current(),
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'childFinancials' => $childFinancials,
            'recentInvoices' => $recentInvoices,
            'recentPayments' => $recentPayments,
        ]);
    }
}
