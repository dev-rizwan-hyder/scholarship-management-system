@extends('layouts.app')
@section('title', 'Notifications | Scholarship System')
@section('page-title', 'Notifications')
@section('content')
<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="fa-solid fa-bell me-1 text-primary"></i> Notifications
            @if(($unreadCount ?? 0) > 0)<span class="badge bg-danger">{{ $unreadCount }} unread</span>@endif
        </h4>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-sm btn-outline-primary rounded-pill">Mark all as read</button>
        </form>
    </div>

    @forelse($notifications as $notification)
        <div class="border rounded-3 p-3 mb-2 {{ $notification->read_at ? '' : 'bg-light' }}">
            <div class="d-flex justify-content-between gap-2">
                <div>
                    <strong>{{ $notification->data['title'] ?? 'Notification' }}</strong>
                    <p class="mb-1">{{ $notification->data['body'] ?? '' }}</p>
                    <small class="text-muted">{{ optional($notification->created_at)->format('d M Y, H:i') }} &middot; {{ str_replace('_', ' ', $notification->data['type'] ?? '') }}</small>
                    @if(!empty($notification->data['url']))
                        <a class="small ms-2" href="{{ $notification->data['url'] }}">Open</a>
                    @endif
                </div>
                @if(!$notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        <button class="btn btn-sm btn-primary rounded-pill">Mark read</button>
                    </form>
                @else
                    <span class="badge bg-secondary">Read</span>
                @endif
            </div>
        </div>
    @empty
        <div class="alert alert-info mb-0">No notifications yet.</div>
    @endforelse

    <div class="mt-3">{{ $notifications->links() }}</div>
</div>
@endsection
