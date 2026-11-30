<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
            }))
            ->when($request->input('role'), fn ($q, $role) => $q->where('role', $role))
            ->withCount('shipments')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $request->only(['q', 'role']),
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            return redirect()->route('users.index')
                ->with('error', 'You cannot remove your own administrator role.');
        }

        $previous = $user->role->value;
        $user->update(['role' => $validated['role']]);

        $this->auditService->log($request->user(), 'user.role_changed', $user, null, [
            'from' => $previous,
            'to' => $validated['role'],
        ]);

        return redirect()->route('users.index')->with('success', "Role for {$user->name} updated.");
    }
}