<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->has('is_active')) {
            $newActive = $request->boolean('is_active');
        } elseif ($request->filled('status')) {
            $newActive = $request->input('status') === 'active';
        } else {
            $newActive = ! $user->is_active;
        }

        if ((int) $user->id === (int) $request->user()->id && ! $newActive) {
            $message = 'Admin tidak dapat menonaktifkan akunnya sendiri.';

            return back()
                ->with('error', $message)
                ->withErrors(['user' => $message]);
        }

        $user->forceFill([
            'is_active' => $newActive,
        ])->save();

        $statusMessage = $newActive
            ? "Akun {$user->name} berhasil diaktifkan."
            : "Akun {$user->name} telah dinonaktifkan.";

        return back()->with('status', $statusMessage);
    }
}

