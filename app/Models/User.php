<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * Email Admin Pusat yang terproteksi.
     */
    public const SUPER_ADMIN_EMAIL = 'admin@griyarasa.com';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'avatar',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /* ============================================================
     * RELASI
     * ============================================================ */
    public function recipes()      { return $this->hasMany(Recipe::class); }
    public function bookmarks()    { return $this->hasMany(Bookmark::class); }
    public function ratings()      { return $this->hasMany(Rating::class); }
    public function tips()         { return $this->hasMany(Tip::class); }
    public function tipBookmarks() { return $this->hasMany(TipBookmark::class); }

    public function hasSavedTip($tipId)
    {
        return $this->tipBookmarks()->where('tip_id', $tipId)->exists();
    }

    /* ============================================================
     * HELPER ROLE & PROTEKSI
     * ============================================================ */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        $configuredEmail = config('app.super_admin_email');
        $protectedEmails = array_filter([
            self::SUPER_ADMIN_EMAIL,
            $configuredEmail,
        ]);

        return in_array(
            strtolower(trim((string) $this->email)),
            array_map(fn($e) => strtolower(trim((string) $e)), $protectedEmails),
            true
        );
    }

    public function isAdminTarget(): bool
    {
        return $this->isAdmin() || $this->isSuperAdmin();
    }

    /**
     * Aturan Ubah Peran:
     * - Admin Pusat terkunci total (tidak bisa diubah siapa pun).
     * - Jika yang login adalah Admin Pusat -> BISA ubah admin lain & user.
     * - Jika yang login adalah Admin Biasa -> HANYA bisa ubah user biasa.
     */
    public function canBeRoleChangedBy(User $actor): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true; // Admin pusat bebas mengubah peran admin lain & user
        }

        if ($actor->isAdmin() && $this->isAdmin()) {
            return false; // Admin biasa dilarang mengubah sesama admin
        }

        return $actor->isAdmin();
    }

    /**
     * Aturan Hapus Akun:
     * - Admin Pusat tidak bisa dihapus siapa pun.
     * - Tidak bisa menghapus diri sendiri.
     * - Jika yang login adalah Admin Pusat -> BISA hapus admin lain & user.
     * - Jika yang login adalah Admin Biasa -> HANYA bisa hapus user biasa.
     */
    public function canBeDeletedBy(User $actor): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        if ((int) $actor->id === (int) $this->id) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true; // Admin pusat bebas menghapus admin lain & user
        }

        if ($actor->isAdmin() && $this->isAdmin()) {
            return false; // Admin biasa dilarang menghapus sesama admin
        }

        return $actor->isAdmin();
    }
}