<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUserFilterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(AdminUserFilterRequest $request): View
    {
        $filters = $request->validated();
        $users = User::query()
            ->with('driverProfile')
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function suspend(User $user): RedirectResponse
    {
        abort_if($user->role === 'admin' || $user->is(auth()->user()), 403);

        $user->update(['is_suspended' => true]);

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil ditangguhkan.');
    }

    public function activate(User $user): RedirectResponse
    {
        $user->update(['is_suspended' => false]);

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil diaktifkan kembali.');
    }
}
