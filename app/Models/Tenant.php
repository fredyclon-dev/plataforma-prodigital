<?php

namespace App\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model implements HasName
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name',
        'slug',
        'nif',
        'email',
        'phone',
        'brand_color',
        'logo_path',
        'hero_title',
        'hero_subtitle',
        'hero_image_path',
        'gallery_images',
        'address',
        'opening_hours',
        'whatsapp_phone',
        'status',
        'is_demo',
        'calendar_token',
        'stripe_customer_id',
        'subscription_status',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'gallery_images' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (empty($tenant->slug)) {
                $tenant->slug = self::generateUniqueSlug($tenant->name);
            }
            if (empty($tenant->brand_color)) {
                $tenant->brand_color = '#1B4332';
            }
            if (empty($tenant->calendar_token)) {
                $tenant->calendar_token = bin2hex(random_bytes(32));
            }
        });
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'negocio';
        $slug = $base;
        $counter = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'tenant_module')
            ->withPivot(['id', 'status', 'activated_at'])
            ->withTimestamps();
    }

    public function tenantModules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function barberServices(): HasMany
    {
        return $this->hasMany(BarberService::class);
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function nailServices(): HasMany
    {
        return $this->hasMany(NailService::class);
    }

    public function nailSpecialists(): HasMany
    {
        return $this->hasMany(NailSpecialist::class);
    }

    public function nailAppointments(): HasMany
    {
        return $this->hasMany(NailAppointment::class);
    }

    public function sportsCourts(): HasMany
    {
        return $this->hasMany(SportsCourt::class);
    }

    public function courtBookings(): HasMany
    {
        return $this->hasMany(CourtBooking::class);
    }

    public function restaurantCategories(): HasMany
    {
        return $this->hasMany(RestaurantCategory::class);
    }

    public function restaurantDishes(): HasMany
    {
        return $this->hasMany(RestaurantDish::class);
    }

    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function restaurantReservations(): HasMany
    {
        return $this->hasMany(RestaurantReservation::class);
    }

    public function catalogCategories(): HasMany
    {
        return $this->hasMany(CatalogCategory::class);
    }

    public function catalogProducts(): HasMany
    {
        return $this->hasMany(CatalogProduct::class);
    }

    public function catalogOrders(): HasMany
    {
        return $this->hasMany(CatalogOrder::class);
    }

    public function catalogSettings(): HasMany
    {
        return $this->hasMany(CatalogSetting::class);
    }

    public function servicePackages(): HasMany
    {
        return $this->hasMany(ServicePackage::class);
    }

    public function portfolioProjects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class);
    }

    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class);
    }

    public function cashflowMovements(): HasMany
    {
        return $this->hasMany(CashflowMovement::class);
    }

    public function ensureCalendarToken(): string
    {
        if (trim((string) $this->calendar_token) === '') {
            $token = bin2hex(random_bytes(32));
            $this->forceFill(['calendar_token' => $token])->save();
        }

        return (string) $this->calendar_token;
    }

    public function regenerateCalendarToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->update(['calendar_token' => $token]);

        return $token;
    }

    /**
     * @param  array<int, string>  $moduleKeys
     */
    public function hasAnyActiveModule(array $moduleKeys): bool
    {
        return $this->tenantModules()
            ->where('status', TenantModule::STATUS_ACTIVE)
            ->whereHas('module', fn ($q) => $q->whereIn('key', $moduleKeys)->where('is_active', true))
            ->exists();
    }

    public function primaryPublicUrl(): string
    {
        if ($this->hasActiveModule(Module::KEY_BARBERIA)) {
            return route('public.booking.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_NAILS)) {
            return route('public.nails.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_PISTAS)) {
            return route('public.pistas.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_RESTAURANTE)) {
            return route('public.restaurante.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_LATINOS)) {
            return route('public.latinos.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_DISTRIBUIDORA)) {
            return route('public.distribuidora.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_REFORMAS)) {
            return route('public.reformas.show', ['tenant' => $this->slug]);
        }
        if ($this->hasActiveModule(Module::KEY_LIMPIEZA)) {
            return route('public.limpieza.show', ['tenant' => $this->slug]);
        }

        return route('public.booking.show', ['tenant' => $this->slug]);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasActiveModule(string $moduleKey): bool
    {
        return $this->tenantModules()
            ->where('status', TenantModule::STATUS_ACTIVE)
            ->whereHas('module', fn ($q) => $q->where('key', $moduleKey)->where('is_active', true))
            ->exists();
    }

    public function activateModule(Module $module): TenantModule
    {
        return TenantModule::updateOrCreate(
            [
                'tenant_id' => $this->getKey(),
                'module_id' => $module->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now(),
            ]
        );
    }

    public function suspendAllModules(): void
    {
        $this->tenantModules()->update([
            'status' => TenantModule::STATUS_SUSPENDED,
        ]);
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $rawPhone = $this->whatsapp_phone ?: $this->phone;
        $digits = preg_replace('/\D+/', '', (string) $rawPhone);

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 9) {
            $digits = '34'.$digits;
        }

        $base = "https://wa.me/{$digits}";

        if ($message !== null && $message !== '') {
            return $base.'?text='.rawurlencode($message);
        }

        return $base;
    }

    public function brandContrastColor(): string
    {
        $hex = ltrim((string) ($this->brand_color ?: '#1B4332'), '#');
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return '#FFFFFF';
        }

        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $luminance = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);

        return $luminance > 0.52 ? '#09090B' : '#FFFFFF';
    }
}
