<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Notifications\VesselhostNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class AdminBroadcastController
{
    public function index()
    {
        $customers = User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email']);
        return view('admin.broadcasts', compact('customers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:2', 'max:5000'],
            'audience' => ['required', Rule::in(['all', 'selected'])],
            'customer_ids' => ['required_if:audience,selected', 'array', 'min:1'],
            'customer_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', 'customer')],
            'delivery' => ['required', Rule::in(['in_app', 'email', 'both'])],
            'url' => ['nullable', 'string', 'max:500', 'regex:/^\/(?!\/)[^\s]*$/'],
        ]);

        $recipients = User::where('role', 'customer');
        if ($data['audience'] === 'selected') {
            $recipients->whereIn('id', $data['customer_ids'] ?? []);
        }

        $users = $recipients->get();
        abort_if($users->isEmpty(), 422, 'There are no customers in the selected audience.');

        Notification::send($users, new VesselhostNotification(
            $data['title'],
            $data['message'],
            $data['url'] ?? null,
            'announcement',
            $data['delivery']
        ));

        app(ActivityLogger::class)->log(
            'notifications.broadcast.sent',
            'notifications',
            'Administrator sent a broadcast to ' . $users->count() . ' customer(s): ' . $data['title'],
            null,
            'success',
            [
                'title' => $data['title'],
                'recipient_count' => $users->count(),
                'audience' => $data['audience'],
                'delivery' => $data['delivery'],
            ]
        );

        $deliveryLabel = match ($data['delivery']) {
            'email' => 'email',
            'both' => 'in-app and email',
            default => 'in-app',
        };

        return back()->with('status', 'Broadcast sent to ' . $users->count() . ' customer(s) by ' . $deliveryLabel . '.');
    }
}
