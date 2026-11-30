@extends('layouts.app')

@section('title', 'Notifications')
@section('subtitle', 'In-app updates for shipment and exception activity')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">Notifications</h1>
            <p class="text-sm text-slate-500">{{ $notifications->total() }} message(s)</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Mark all as read</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <ul class="divide-y divide-slate-100">
            @forelse($notifications as $notification)
                <li class="flex items-start gap-3 px-5 py-4 {{ $notification->read_at ? '' : 'bg-brand-50/40' }}">
                    <span class="mt-1 h-2 w-2 flex-none rounded-full {{ $notification->read_at ? 'bg-slate-200' : 'bg-brand-600' }}"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold text-slate-800">{{ $notification->title }}</p>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">{{ str_replace('_', ' ', $notification->type) }}</span>
                            <span class="text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $notification->message }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs">
                            @if($notification->shipment)
                                <a href="{{ route('shipments.show', $notification->shipment) }}" class="font-semibold text-brand-700 hover:text-brand-800">View shipment {{ $notification->shipment->shipment_number }}</a>
                            @endif
                            @if(! $notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <button type="submit" class="font-medium text-slate-500 hover:text-slate-700">Mark as read</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-slate-500">No notifications yet.</li>
            @endforelse
        </ul>
        <div class="border-t border-slate-100 px-5 py-3">{{ $notifications->links() }}</div>
    </div>
@endsection