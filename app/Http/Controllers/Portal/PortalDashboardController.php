<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function index(): View
    {
        return view('portal.dashboard', [
            'user' => Auth::user(),
            'school' => SchoolSetting::current(),
        ]);
    }
}
