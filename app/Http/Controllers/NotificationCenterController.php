<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class NotificationCenterController extends Controller
{
    public function index(Request $request, NotificationService $notificationService)
    {
        $user = $request->user();
        $allNotifications = $notificationService->withReadState($user, $notificationService->items($user));
        $readFilter = in_array($request->input('read'), ['all', 'unread', 'read'], true) ? $request->input('read') : 'all';
        $notifications = $allNotifications
            ->when($readFilter === 'unread', fn ($items) => $items->where('is_read', false))
            ->when($readFilter === 'read', fn ($items) => $items->where('is_read', true))
            ->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedNotifications = new LengthAwarePaginator(
            $notifications->forPage($page, 20)->values(),
            $notifications->count(),
            20,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('notifications.index', [
            'notifications' => $paginatedNotifications,
            'summaryItems' => $notificationService->summary($user, $allNotifications),
            'unreadCount' => $allNotifications->where('is_read', false)->count(),
            'readFilter' => $readFilter,
        ]);
    }

    public function read(string $key, NotificationService $notificationService): RedirectResponse
    {
        $notificationService->markRead(request()->user(), $key);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(NotificationService $notificationService): RedirectResponse
    {
        $notificationService->markAllRead(request()->user());

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function open(string $key, NotificationService $notificationService): RedirectResponse
    {
        $notification = $notificationService->markRead(request()->user(), $key);

        return redirect()->to($notification['url']);
    }
}
