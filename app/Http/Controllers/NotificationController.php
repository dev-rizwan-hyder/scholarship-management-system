<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Per-user database notifications (Phase 5). A notification is only
 * visible to its notifiable owner; other users get 404.
 */
class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function index(Request $request)
    {
        $perPage = $this->validatedPerPage($request);
        $user = Auth::user();

        $query = Notification::where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $user->id)
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->when($request->filled('type'), fn ($q) => $q->where('data', 'like', '%' . $request->input('type') . '%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        return view('notifications.index', [
            'notifications' => $query->paginate($perPage)->withQueryString(),
            'unreadCount' => $this->notifications->unreadCount($user),
        ]);
    }

    public function unreadCount()
    {
        return response()->json(['unread' => $this->notifications->unreadCount(Auth::user())]);
    }

    public function markRead(Request $request, Notification $notification)
    {
        $user = Auth::user();
        if (!$this->owns($user, $notification)) {
            abort(404);
        }

        $this->notifications->markRead($user, $notification);

        if ($request->expectsJson()) {
            return response()->json($notification->refresh());
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $user = Auth::user();
        $this->notifications->markAllRead($user);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'All notifications marked as read.']);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    private function owns($user, Notification $notification): bool
    {
        return (string) $notification->notifiable_type === \App\Models\User::class
            && (int) $notification->notifiable_id === (int) $user->id;
    }
}
