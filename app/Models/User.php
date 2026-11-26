<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * Email Admin Pusat yang terproteksi.
     * Akun ini tidak bisa dihapus / diturunkan perannya oleh admin manapun.
     * ⚠️ Ganti dengan email admin pusat Anda yang sebenarnya di database.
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
     *  RELASI
     * ============================================================ */

    public function recipes()   { return $this->hasMany(Recipe::class); }
    public function bookmarks() { return $this->hasMany(Bookmark::class); }
    public function ratings()   { return $this->hasMany(Rating::class); }
    public function tips()      { return $this->hasMany(Tip::class); }

    // Relasi ke tabel simpanan tips
    public function tipBookmarks()
    {
        return $this->hasMany(TipBookmark::class);
    }

    // Fungsi untuk mengecek apakah user sudah menyimpan tips ini
    public function hasSavedTip($tipId)
    {
        return $this->tipBookmarks()->where('tip_id', $tipId)->exists();
    }

    /* ============================================================
     *  HELPER ROLE
     * ============================================================ */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /* ============================================================
     *  🔒 PROTEKSI ADMIN PUSAT
     * ============================================================ */

    /**
     * Cek apakah user ini adalah Admin Pusat (terproteksi).
     */
    public function isSuperAdmin(): bool
    {
        return $this->email === self::SUPER_ADMIN_EMAIL;
    }

    /**
     * Cek apakah user ini boleh dihapus oleh admin lain.
     */
    public function canBeDeleted(): bool
    {
        return ! $this->isSuperAdmin();
    }

    /**
     * Cek apakah peran user ini boleh diubah.
     */
    public function canRoleBeChanged(): bool
    {
        return ! $this->isSuperAdmin();
    }

    /* ============================================================
     *  🆕 PROTEKSI ANTAR ADMIN
     * ============================================================ */

    /**
     * Cek apakah target user ini adalah admin (termasuk admin pusat).
     */
    public function isAdminTarget(): bool
    {
        return $this->isAdmin() || $this->isSuperAdmin();
    }

    /**
     * Cek apakah user ini boleh diubah perannya oleh $actor.
     * Aturan:
     *  - Admin pusat tidak bisa diubah SIAPA PUN.
     *  - Admin biasa tidak bisa mengubah admin lain.
     *  - Selain itu boleh.
     */
    public function canBeRoleChangedBy(User $actor): bool
    {
        if ($this->isSuperAdmin()) {
            return false; // Admin pusat terkunci total
        }

        // Admin tidak boleh mengubah admin lain
        if ($actor->isAdmin() && $this->isAdmin()) {
            return false;
        }

        return true;
    }

    /**
     * Cek apakah user ini boleh dihapus oleh $actor.
     * Aturan:
     *  - Admin pusat tidak bisa dihapus SIAPA PUN.
     *  - Tidak bisa hapus diri sendiri.
     *  - Admin biasa tidak bisa menghapus admin lain.
     */
    public function canBeDeletedBy(User $actor): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        if ($actor->id === $this->id) {
            return false; // Tidak bisa hapus diri sendiri
        }

        if ($actor->isAdmin() && $this->isAdmin()) {
            return false; // Admin tidak boleh hapus admin lain
        }

        return true;
    }
}