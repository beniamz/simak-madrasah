<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\SchoolSetting;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalInvoiceController extends Controller
{
    public function __construct(private readonly ParentPortalService $portalService) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = [
            'student_id' => $request->filled('student_id') ? $request->integer('student_id') : null,
            'status' => $request->string('status')->trim()->toString() ?: null,
            'search' => $request->string('search')->trim()->toString() ?: null,
        ];

        $students = $this->portalService->getAccessibleStudents($user);
        $invoices = $this->portalService->getPaginatedInvoices($user, $filters);

        return view('portal.invoices.index', [
            'user' => $user,
            'school' => SchoolSetting::current(),
            'students' => $students,
            'invoices' => $invoices,
            'filters' => $filters,
        ]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'student.activeEnrollment.schoolClass',
            'academicYear',
            'schoolClass',
            'semester',
            'items.paymentType',
            'adjustments.creator',
            'allocations.payment.paymentMethod',
        ]);

        return view('portal.invoices.show', [
            'user' => Auth::user(),
            'school' => SchoolSetting::current(),
            'invoice' => $invoice,
        ]);
    }
}
