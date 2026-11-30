@extends('layouts.app')

@section('title', 'Users')
@section('subtitle', 'Manage roles and access')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">Users</h1>
            <p class="text-sm text-slate-500">{{ $users->total() }} account(s). Roles are enforced on the server.</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name or email"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <option value="">All roles</option>
                @foreach(\App\Enums\UserRole::cases() as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3">User</th>
                        <th class="px-3 py-3">Role</th>
                        <th class="px-3 py-3">Shipments</th>
                        <th class="px-3 py-3">Joined</th>
                        <th class="px-5 py-3 text-right">Change role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $user->name }} @if($user->id === auth()->id())<span class="text-[10px] font-medium text-brand-700">(you)</span>@endif</p>
                                <p class="text-[11px] text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset
                                    {{ $user->isAdmin() ? 'bg-purple-50 text-purple-700 ring-purple-600/20' : ($user->isOperator() ? 'bg-sky-50 text-sky-700 ring-sky-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20') }}">
                                    {{ $user->role->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">{{ $user->shipments_count }}</td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <form method="POST" action="{{ route('users.role', $user) }}" class="flex items-center justify-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none">
                                        @foreach(\App\Enums\UserRole::cases() as $role)
                                            <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $users->links() }}</div>
    </div>

    <p class="mt-3 text-[11px] text-slate-400">Customers can self-register as customer accounts. Staff roles are managed here by administrators.</p>
@endsection