<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SchoolSetting;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalPaymentController extends Controller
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
        $payments = $this->portalService->getPaginatedPayments($user, $filters);

        return view('portal.payments.index', [
            'user' => $user,
            'school' => SchoolSetting::current(),
            'students' => $students,
            'payments' => $payments,
            'filters' => $filters,
        ]);
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'student.activeEnrollment.schoolClass',
            'academicYear',
            'paymentMethod',
            'cashAccount',
            'allocations.invoice.items.paymentType',
            'refunds',
            'receiver',
        ]);

        return view('portal.payments.show', [
            'user' => Auth::user(),
            'school' => SchoolSetting::current(),
            'payment' => $payment,
        ]);
    }
}
