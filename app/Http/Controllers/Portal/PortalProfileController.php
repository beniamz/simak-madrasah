<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdatePortalPasswordRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use App\Models\SchoolSetting;
use App\Services\ParentPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalProfileController extends Controller
{
    public function __construct(private readonly ParentPortalService $portalService) {}

    public function edit(): View
    {
        $user = Auth::user()->load('parentProfile');

        return view('portal.profile.edit', [
            'user' => $user,
            'parentProfile' => $user->parentProfile,
            'school' => SchoolSetting::current(),
        ]);
    }

    public function update(UpdatePortalProfileRequest $request): RedirectResponse
    {
        $this->portalService->updateOwnProfile(Auth::user(), $request->validated());

        return redirect()->route('portal.profile.edit')
            ->with('status', 'Profil akun portal berhasil diperbarui.');
    }

    public function updatePassword(UpdatePortalPasswordRequest $request): RedirectResponse
    {
        $this->portalService->updateOwnPassword(Auth::user(), $request->validated('password'));

        return redirect()->route('portal.profile.edit')
            ->with('status', 'Kata sandi akun berhasil diubah.');
    }
}
