<?php

namespace Tests\Feature;

use App\Filament\App\Pages\CatalogSettingsPage;
use App\Models\CatalogCategory;
use App\Models\CatalogProduct;
use App\Models\CatalogSetting;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_store_without_settings_uses_generic_defaults_without_demo_locations(): void
    {
        $tenant = Tenant::create([
            'name' => 'Tienda Nueva Sin Ajustes',
            'slug' => 'tienda-nueva-sin-ajustes',
            'email' => 'hola@tiendanueva.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenant->activateModule(Module::where('key', Module::KEY_DISTRIBUIDORA)->firstOrFail());

        $this->get('/d/tienda-nueva-sin-ajustes')
            ->assertOk()
            ->assertSee('Mañana (09:30 - 13:30)')
            ->assertSee('Tarde (16:30 - 20:30)')
            ->assertSee('Recogida en tienda')
            ->assertDontSee('Son Castelló');
    }

    public function test_tenant_isolation_for_catalog_settings_slots(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        $otherTenant = Tenant::create([
            'name' => 'Colmado Norte',
            'slug' => 'colmado-norte',
            'email' => 'norte@ejemplo.test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherTenant->activateModule(Module::where('key', Module::KEY_LATINOS)->firstOrFail());

        TenantContext::runFor($otherTenant, function (): void {
            CatalogSetting::create([
                'module_key' => Module::KEY_LATINOS,
                'delivery_enabled' => true,
                'delivery_slots' => ['Franja Exclusiva Norte (11:00 - 13:00)'],
                'pickup_enabled' => true,
                'pickup_label' => 'Recogida Mostrador Norte',
                'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
            ]);
        });

        // Colmado Latino no ve las franjas de Colmado Norte
        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertDontSee('Franja Exclusiva Norte (11:00 - 13:00)')
            ->assertDontSee('Recogida Mostrador Norte');

        // Colmado Norte ve las suyas
        $this->get('/l/colmado-norte')
            ->assertOk()
            ->assertSee('Franja Exclusiva Norte (11:00 - 13:00)')
            ->assertSee('Recogida Mostrador Norte');

        // Colmado Latino rechaza la franja de Colmado Norte y cualquier franja inventada
        $product = TenantContext::runFor($colmado, fn () => CatalogProduct::firstOrFail());

        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'customer_name' => 'Cliente Test',
            'customer_phone' => '661000111',
            'delivery_zone' => 'Calle Mayor 10',
            'delivery_slot' => 'Franja Inventada 03:00',
        ])->assertSessionHasErrors('delivery_slot');

        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            'customer_name' => 'Cliente Test',
            'customer_phone' => '661000111',
            'delivery_zone' => 'Calle Mayor 10',
            'delivery_slot' => 'Franja Exclusiva Norte (11:00 - 13:00)',
        ])->assertSessionHasErrors('delivery_slot');
    }

    public function test_business_without_catalog_module_cannot_access_settings_page(): void
    {
        $barberOwner = User::where('email', 'marc@tramuntana.test')->firstOrFail();

        $this->actingAs($barberOwner)
            ->get('/app/barberia-tramuntana/catalog-settings')
            ->assertForbidden();
    }

    public function test_catalog_settings_page_validates_and_saves_custom_options(): void
    {
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        $this->actingAs($mateo);
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($colmado);

        // Rechaza ambas formas de entrega desactivadas
        Livewire::test(CatalogSettingsPage::class)
            ->fillForm([
                'delivery_enabled' => false,
                'pickup_enabled' => false,
                'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
            ])
            ->call('save')
            ->assertHasFormErrors(['delivery_enabled']);

        // Rechaza reparto activo sin ninguna franja
        Livewire::test(CatalogSettingsPage::class)
            ->fillForm([
                'delivery_enabled' => true,
                'delivery_slots' => [],
                'pickup_enabled' => true,
                'pickup_label' => 'Recogida en tienda',
                'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
            ])
            ->call('save')
            ->assertHasFormErrors(['delivery_slots']);

        // Rechaza importes negativos
        Livewire::test(CatalogSettingsPage::class)
            ->fillForm([
                'delivery_enabled' => true,
                'delivery_slots' => [['label' => 'Mañana (10:00 - 14:00)']],
                'pickup_enabled' => true,
                'pickup_label' => 'Recogida en tienda',
                'delivery_fee' => -3,
                'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
            ])
            ->call('save')
            ->assertHasFormErrors(['delivery_fee']);

        // Guarda configuración válida correctamente
        Livewire::test(CatalogSettingsPage::class)
            ->fillForm([
                'delivery_enabled' => true,
                'delivery_slots' => [
                    ['label' => 'Mañana (10:00 - 14:00)'],
                    ['label' => 'Tarde (17:00 - 20:00)'],
                ],
                'pickup_enabled' => true,
                'pickup_label' => 'Recogida en mostrador',
                'delivery_fee' => '3.50',
                'free_delivery_from' => '35.00',
                'min_order_amount' => '15.00',
                'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO, CatalogSetting::PAYMENT_BIZUM],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = TenantContext::runFor($colmado, fn () => CatalogSetting::forModule(Module::KEY_LATINOS));
        $this->assertTrue($saved->exists);
        $this->assertSame(['Mañana (10:00 - 14:00)', 'Tarde (17:00 - 20:00)'], $saved->effectiveDeliverySlots());
        $this->assertSame('Recogida en mostrador', $saved->effectivePickupLabel());
        $this->assertSame('3.50', (string) $saved->delivery_fee);
        $this->assertSame('35.00', (string) $saved->free_delivery_from);
        $this->assertSame('15.00', (string) $saved->min_order_amount);
        $this->assertSame([CatalogSetting::PAYMENT_EFECTIVO, CatalogSetting::PAYMENT_BIZUM], $saved->effectivePaymentMethods());
    }
}
