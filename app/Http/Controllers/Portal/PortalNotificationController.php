<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalNotificationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $notifications = $user->notifications()->latest()->paginate(15);

        return view('portal.notifications.index', [
            'user' => $user,
            'school' => SchoolSetting::current(),
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(string $notificationId): RedirectResponse
    {
        $user = Auth::user();
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();

        $targetUrl = $notification->data['url'] ?? null;
        if (is_string($targetUrl) && str_starts_with($targetUrl, url('/portal'))) {
            return redirect($targetUrl);
        }

        return redirect()->route('portal.notifications.index')
            ->with('status', 'Notifikasi telah ditandai sebagai dibaca.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        Auth::user()->unreadNotifications->markAsRead();

        return redirect()->route('portal.notifications.index')
            ->with('status', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }
}
