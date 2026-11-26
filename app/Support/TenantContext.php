<?php

namespace App\Support;

use App\Models\Tenant;
use Filament\Facades\Filament;

class TenantContext
{
    private static ?Tenant $tenant = null;

    private static ?int $tenantId = null;

    private static bool $bypassed = false;

    public static function set(?Tenant $tenant): void
    {
        self::$tenant = $tenant;
        self::$tenantId = $tenant?->getKey();
    }

    public static function setId(?int $tenantId): void
    {
        self::$tenant = null;
        self::$tenantId = $tenantId;
    }

    public static function clear(): void
    {
        self::$tenant = null;
        self::$tenantId = null;
        self::$bypassed = false;
    }

    public static function current(): ?Tenant
    {
        if (self::$tenant !== null) {
            return self::$tenant;
        }

        if (class_exists(Filament::class)) {
            $filamentTenant = Filament::getTenant();
            if ($filamentTenant instanceof Tenant) {
                return $filamentTenant;
            }
        }

        if (self::$tenantId !== null) {
            self::$tenant = Tenant::find(self::$tenantId);

            return self::$tenant;
        }

        return null;
    }

    public static function currentId(): ?int
    {
        if (self::$tenantId !== null) {
            return self::$tenantId;
        }

        if (class_exists(Filament::class)) {
            $filamentTenant = Filament::getTenant();
            if ($filamentTenant instanceof Tenant) {
                return (int) $filamentTenant->getKey();
            }
        }

        return null;
    }

    public static function isBypassed(): bool
    {
        return self::$bypassed;
    }

    public static function isSuperAdminPanel(): bool
    {
        if (! class_exists(Filament::class)) {
            return false;
        }

        $panel = Filament::getCurrentPanel();
        if ($panel?->getId() !== 'admin') {
            return false;
        }

        $user = auth()->user();

        return (bool) ($user && $user->is_superadmin);
    }

    /**
     * Execute a callback within the scope of a specific tenant.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runFor(Tenant|int $tenant, callable $callback): mixed
    {
        $previousTenant = self::$tenant;
        $previousTenantId = self::$tenantId;
        $previousBypassed = self::$bypassed;

        try {
            self::$bypassed = false;
            if ($tenant instanceof Tenant) {
                self::set($tenant);
            } else {
                self::setId($tenant);
            }

            return $callback();
        } finally {
            self::$tenant = $previousTenant;
            self::$tenantId = $previousTenantId;
            self::$bypassed = $previousBypassed;
        }
    }

    /**
     * Execute a callback without tenant scoping (for system webhooks, admin jobs, and seeders).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutTenant(callable $callback): mixed
    {
        $previousBypassed = self::$bypassed;

        try {
            self::$bypassed = true;

            return $callback();
        } finally {
            self::$bypassed = $previousBypassed;
        }
    }
}
