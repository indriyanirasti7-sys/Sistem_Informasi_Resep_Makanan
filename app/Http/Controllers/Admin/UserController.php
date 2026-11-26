<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // Tambahkan 'tipBookmarks' jika ingin menghitungnya juga di halaman index
        $query = User::withCount(['bookmarks', 'ratings', 'tipBookmarks']);

        /* Filter role */
        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        /* Search */
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn($qb) =>
                $qb->where('name', 'like', "%{$q}%")
                   ->orWhere('email', 'like', "%{$q}%")
            );
        }

        /* Sort */
        match ($request->sort) {
            'name_asc'  => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            default     => $query->latest(),
        };

        $users = $query->paginate(10)->withQueryString();

        $totalUsers         = User::count();
        $totalAdmins        = User::where('role', 'admin')->count();
        $newUsersThisMonth  = User::whereMonth('created_at', now()->month)
                                  ->whereYear('created_at', now()->year)
                                  ->count();

        return view('admin.users.daftar_user', compact(
            'users',
            'totalUsers',
            'totalAdmins',
            'newUsersThisMonth'
        ));
    }

    public function show(User $user)
    {
        // SUDAH DIPERBAIKI: Menggunakan 'tipBookmarks' sesuai Model User
        $user->loadCount(['bookmarks', 'ratings', 'tipBookmarks']);

        $user->load([
            'bookmarks.recipe.category',
            'ratings.recipe',
        ]);

        // Flag untuk view agar form edit/hapus bisa disembunyikan
        $isSuperAdmin = $user->isSuperAdmin();

        return view('admin.users.detail_user', compact('user', 'isSuperAdmin'));
    }

    public function update(Request $request, User $user)
    {
        $actor = auth()->user();

        /* 🔒 Admin pusat tidak bisa diubah perannya */
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Peran Admin Pusat tidak dapat diubah.');
        }

        /* 🔒 Admin tidak boleh mengubah admin lain */
        if (! $user->canBeRoleChangedBy($actor)) {
            return back()->with('error', 'Anda tidak dapat mengubah peran admin lain.');
        }

        $validated = $request->validate([
            'role' => 'required|in:admin,user',
        ]);

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Peran {$user->name} berhasil diubah menjadi {$validated['role']}.");
    }

    public function destroy(User $user)
    {
        $actor = auth()->user();

        /* 🔒 Admin pusat tidak bisa dihapus */
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Admin Pusat tidak dapat dihapus dari sistem.');
        }

        /* 🔒 Tidak bisa hapus diri sendiri */
        if ($actor->id === $user->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        /* 🔒 Admin tidak boleh menghapus admin lain */
        if (! $user->canBeDeletedBy($actor)) {
            return back()->with('error', 'Anda tidak dapat menghapus admin lain.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$name} berhasil dihapus.");
    }

    /**
     * Memverifikasi email pengguna secara manual oleh admin.
     */
    public function verifyEmail(User $user)
    {
        $user->email_verified_at = now();
        $user->save();

        return redirect()
            ->back()
            ->with('success', "Status email untuk {$user->name} berhasil diverifikasi.");
    }
}