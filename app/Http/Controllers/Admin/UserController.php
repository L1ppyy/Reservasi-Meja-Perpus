<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NoShowPolicy;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('bookings')
            ->where('role', 'member')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('member_id', 'like', $term));
            })
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /** Buka blokir booking dan mulai hitungan "tidak hadir" dari nol. */
    public function unblock(User $user)
    {
        abort_if($user->isAdmin(), 403);

        NoShowPolicy::lift($user);

        return back()->with('success', "Catatan tidak hadir {$user->name} direset dan blokir booking dibuka.");
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin() || $user->id === auth()->id(), 403);

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', "Akun {$user->name} " . ($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
