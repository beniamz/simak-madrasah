<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Imports\StudentsImport;
use App\Models\SchoolSetting;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function __construct(private readonly ParentPortalService $portalService) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $selectedStudentId = $request->filled('student_id') ? $request->integer('student_id') : null;
        $data = $this->portalService->getDashboardData($user, $selectedStudentId);

        return view('portal.dashboard', array_merge($data, [
            'user' => $user,
            'school' => SchoolSetting::current(),
            'usingDefaultPassword' => Hash::check(StudentsImport::DEFAULT_PORTAL_PASSWORD, (string) $user->password),
        ]));
    }
}
