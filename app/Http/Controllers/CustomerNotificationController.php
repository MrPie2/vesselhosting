<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CustomerNotificationController
{
    public function index()
    {
        $notifications = request()->user()->notifications()->latest()->paginate(25);
        return view('dashboard.notifications', compact('notifications'));
    }

    public function read(string $notification)
    {
        $item = request()->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $url = $item->data['url'] ?? null;
        return $url && str_starts_with($url, '/') && !str_starts_with($url, '//')
            ? redirect($url)
            : redirect()->route(request()->user()->role === 'admin' ? 'admin.notifications' : 'dashboard.notifications');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('status', 'All notifications marked as read.');
    }
}
