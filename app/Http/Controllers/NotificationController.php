<?php

namespace App\Http\Controllers;

use App\Services\InventorySettings;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request, InventorySettings $settings): View
    {
        $all = $this->notifications->forUser($request->user());
        $unread = $all->where('is_read', false)->values();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        return view('notifications.index', [
            'items' => $filter === 'unread' ? $unread : $all,
            'filter' => $filter,
            'timezone' => $settings->timezone(),
            'totalCount' => $all->count(),
            'unreadCount' => $unread->count(),
        ]);
    }

    public function markAsRead(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['nullable', 'string', 'max:150'],
        ]);

        $this->notifications->markAsRead($request->user(), $validated['key'] ?? null);

        return back();
    }
}
