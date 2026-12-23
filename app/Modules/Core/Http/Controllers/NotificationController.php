<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('core.notifications.index', [
            'notifications' => $request->user()?->notifications()->paginate(20),
        ]);
    }

    /**
     * Mark one notification read and follow its link.
     */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()?->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        $root = rtrim(url('/'), '/');
        if (is_string($url) && ($url === $root || str_starts_with($url, $root.'/'))) {
            return redirect()->away($url);
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()?->unreadNotifications->markAsRead();

        return back()->with('success', __('All notifications marked as read.'));
    }
}
