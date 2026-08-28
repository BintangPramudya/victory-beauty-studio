<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Legacy role string -> default permissions.
     * Used as a fallback for users without a role_id
     * (created before the RBAC system or with legacy data).
     */
    public const LEGACY_ROLE_PERMISSIONS = [
        'Admin' => null, // null = all permissions
        'Cashier' => [
            'pos.view', 'pos.transaction', 'pos.session',
            'products.view', 'categories.view', 'customers.view',
            'packages.view', 'promos.view', 'therapists.view',
            'reports.view', 'reports.export',
        ],
        'Stok' => [
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete',
            'inventories.view', 'inventories.create',
            'promos.view', 'promos.create', 'promos.edit', 'promos.delete',
            'packages.view', 'packages.create', 'packages.edit', 'packages.delete',
            'therapists.view', 'therapists.create', 'therapists.edit', 'therapists.delete',
            'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
            'purchases.view', 'purchases.create', 'purchases.edit', 'purchases.delete', 'purchases.receive',
        ],
        'Manager' => [
            'reports.view', 'reports.export',
            'products.view', 'categories.view', 'customers.view',
            'inventories.view',
        ],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_id',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function userRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * All permission slugs owned by this user (via role or legacy fallback).
     */
    public function permissionSlugs(): array
    {
        return $this->cachedPermissionSlugs ??= $this->resolvePermissionSlugs();
    }

    protected function resolvePermissionSlugs(): array
    {
        if ($this->isAdmin()) {
            return Permission::pluck('slug')->all();
        }

        if ($this->userRole) {
            return $this->userRole->permissions()->pluck('slug')->all();
        }

        return self::LEGACY_ROLE_PERMISSIONS[$this->role] ?? [];
    }

    protected ?array $cachedPermissionSlugs = null;

    public function isAdmin(): bool
    {
        if ($this->role === 'Admin') {
            return true;
        }

        return (bool) ($this->userRole && $this->userRole->slug === 'admin');
    }

    /**
     * Check whether the user holds any of the given roles (by slug or name).
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        $roleNames = array_map('strtolower', $roles);

        if ($this->userRole) {
            if (in_array(strtolower($this->userRole->slug), $roleNames) ||
                in_array(strtolower($this->userRole->name), $roleNames)) {
                return true;
            }
        }

        return in_array(strtolower((string) $this->role), $roleNames);
    }

    /**
     * Display name of the user's role for badges/sidebar.
     */
    public function displayRole(): string
    {
        if ($this->userRole) {
            return $this->userRole->name;
        }

        return (string) $this->role;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        return in_array($permissionSlug, $this->permissionSlugs(), true);
    }

    public function hasAnyPermission(array $permissionSlugs): bool
    {
        foreach ($permissionSlugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }
}