<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'role',
        'status',
        'last_login_at',
        'avatar',
        'phone',
        'notes',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_login_at' => 'datetime',
    ];

    /**
     * Role yang mewarisi hak akses role lain.
     *
     * osm_service_manager memiliki seluruh hak akses DMO, ditambah hak akses
     * khususnya sendiri (persetujuan BASTO, prognosa, addendum).
     */
    public const ROLE_INHERITS = [
        'osm_service_manager' => ['dmo'],
    ];

    /**
     * Cek apakah user memiliki role tertentu (pencocokan PERSIS).
     *
     * Dipakai untuk pembatasan data (mis. SM hanya melihat proyek binaannya)
     * dan percabangan tampilan. Untuk pengecekan HAK AKSES fitur/halaman,
     * gunakan hasAccess().
     */
    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles);
        }
        return $this->role === $roles;
    }

    /**
     * Cek apakah user berhak mengakses fitur yang diperuntukkan bagi role tertentu.
     *
     * - admin       : akses penuh ke semua fitur.
     * - SM          : lolos untuk fitur 'osm_service_manager' dan seluruh fitur 'dmo'.
     * - role lainnya: hanya fitur untuk role-nya sendiri.
     */
    public function hasAccess(string|array $roles): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        $effectiveRoles = array_merge([$this->role], self::ROLE_INHERITS[$this->role] ?? []);

        return count(array_intersect($effectiveRoles, (array) $roles)) > 0;
    }

    /**
     * Apakah tampilan data user dibatasi hanya pada proyek yang ia supervisi.
     *
     * Service Manager kini melihat SEMUA proyek, jadi selalu false. Untuk
     * membatasi kembali SM ke proyek binaannya, ubah menjadi:
     *     return $this->hasRole('osm_service_manager');
     * (Hak persetujuan/approve tetap terikat pada penugasan masing-masing SM.)
     */
    public function limitedToSupervisedProjects(): bool
    {
        return false;
    }

    /**
     * Cek apakah user aktif.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get distinct service managers in kontrak matching/containing the user's name.
     */
    public function getSupervisedServiceManagers(): array
    {
        $name = strtoupper($this->name);
        return \App\Models\Kontrak::distinct()
            ->whereNotNull('service_manager')
            ->pluck('service_manager')
            ->filter(function($sm) use ($name) {
                return str_contains(strtoupper($sm), $name);
            })
            ->toArray();
    }
}
