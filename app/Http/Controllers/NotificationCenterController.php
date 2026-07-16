<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\StockMovement;
use App\Models\User;

class NotificationCenterController extends Controller
{
    public function index()
    {
        $user = request()->user();

        return view('notifications.index', [
            'pendingUsers' => $user->isAdmin() ? User::where('is_active', true)->where('status', 'pending')->latest()->get() : collect(),
            'pendingMovements' => $user->isAdmin() ? StockMovement::with(['item', 'user'])->where('status', 'pending')->latest()->get() : collect(),
            'pendingItemRequests' => $user->isAdmin() || $user->isPengelola() ? ItemRequest::with(['item', 'user'])->where('status', 'pending')->latest()->get() : collect(),
            'lowStockItems' => $user->isPengguna() ? collect() : Item::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->orderBy('stock')->get(),
            'recentLogs' => $user->isAdmin() ? AuditLog::with('user')->latest()->limit(8)->get() : collect(),
        ]);
    }
}
