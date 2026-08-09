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
        $typeLabels = [
            'user' => 'User baru',
            'movement' => 'Persetujuan transaksi',
            'request' => 'Request barang',
            'stock' => 'Stok rendah',
            'verification-movement' => 'Verifikasi transaksi',
            'verification-opname' => 'Verifikasi stock opname',
            'my-movement' => 'Transaksi saya',
            'my-request' => 'Request saya',
        ];
        $typeOptions = $allNotifications->pluck('type')->unique()->sort()
            ->mapWithKeys(fn (string $type) => [$type => $typeLabels[$type] ?? ucfirst(str_replace('-', ' ', $type))]);
        $typeFilter = $typeOptions->has($request->input('type')) ? $request->input('type') : 'all';
        $search = mb_substr(trim((string) $request->input('q')), 0, 100);
        $notifications = $allNotifications
            ->when($readFilter === 'unread', fn ($items) => $items->where('is_read', false))
            ->when($readFilter === 'read', fn ($items) => $items->where('is_read', true))
            ->when($typeFilter !== 'all', fn ($items) => $items->where('type', $typeFilter))
            ->when($search !== '', fn ($items) => $items->filter(fn (array $item) => str_contains(
                mb_strtolower($item['title'].' '.$item['message']),
                mb_strtolower($search)
            )))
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
            'typeFilter' => $typeFilter,
            'typeOptions' => $typeOptions,
            'search' => $search,
        ]);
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
