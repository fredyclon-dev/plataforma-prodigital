<?php

namespace Tests\Feature;

use App\Models\CatalogCategory;
use App\Models\CatalogOrder;
use App\Models\CatalogOrderItem;
use App\Models\CatalogProduct;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_latinos_and_distribuidora_pages_render_categories_products_and_no_external_assets(): void
    {
        // Variante Latinos (/l/{slug})
        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertSee('Colmado Latino Palma')
            ->assertSee('Harinas y Despensa')
            ->assertSee('Bebidas y Café')
            ->assertSee('Quesos y Congelados')
            ->assertSee('Harina de Maíz Precocida Blanca')
            ->assertSee('Tequeños de Queso Artesanales')
            ->assertSee('https://wa.me/34661440610?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('images.unsplash.com', false);

        // Variante Distribuidora (/d/{slug})
        $this->get('/d/distribuciones-baleares')
            ->assertOk()
            ->assertSee('Distribuciones Baleares 24h')
            ->assertSee('Ofertas de la semana')
            ->assertSee('Bebidas Hostelería')
            ->assertSee('Aceites y Conservas')
            ->assertSee('Envases y Limpieza')
            ->assertSee('Agua Mineral Vidrio 500ml')
            ->assertSee('Servilletas Bar 20x20 2 Capas')
            ->assertSee('https://wa.me/34670800900?text=', false)
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('images.unsplash.com', false);
    }

    public function test_optional_product_photo_hero_and_gallery_render_when_configured(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();
        $colmado->update([
            'hero_image_path' => 'tenant-heroes/colmado-hero.jpg',
            'gallery_images' => [
                'tenant-galleries/colmado-1.jpg',
                'tenant-galleries/colmado-2.jpg',
            ],
        ]);

        TenantContext::runFor($colmado, function (): void {
            CatalogProduct::where('sku', 'LAT-HPAN-1K')
                ->update(['photo_path' => 'catalog-products/harina-pan.jpg']);
        });

        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertSee('id="galeria"', false)
            ->assertSee('storage/tenant-heroes/colmado-hero.jpg', false)
            ->assertSee('storage/tenant-galleries/colmado-1.jpg', false)
            ->assertSee('storage/tenant-galleries/colmado-2.jpg', false)
            ->assertSee('storage/catalog-products/harina-pan.jpg', false);
    }

    public function test_order_totals_are_recalculated_server_side_ignoring_tampered_client_prices(): void
    {
        $dist = Tenant::where('slug', 'distribuciones-baleares')->firstOrFail();

        [$agua, $tonica] = TenantContext::runFor($dist, fn () => [
            CatalogProduct::where('sku', 'DIS-AGU-24')->firstOrFail(),   // promo 14.90 EUR
            CatalogProduct::where('sku', 'DIS-TON-24')->firstOrFail(),   // normal 22.40 EUR
        ]);

        // Intento de manipulación de precios y totales desde el navegador
        $response = $this->post('/d/distribuciones-baleares/pedido', [
            'items' => [
                [
                    'product_id' => $agua->getKey(),
                    'quantity' => 2,
                    'unit_price' => 0.01,
                    'price' => 0.01,
                ],
                [
                    'product_id' => $tonica->getKey(),
                    'quantity' => 1,
                    'unit_price' => 0.01,
                    'price' => 0.01,
                ],
            ],
            'subtotal' => 0.03,
            'total' => 0.03,
            'customer_name' => 'Bar Sa Plaça',
            'customer_phone' => '670 900 111',
            'delivery_zone' => 'Palma · Sindicat',
            'delivery_slot' => 'Reparto 24h · Mañana (08:30 - 13:30)',
        ]);

        $response->assertRedirect();

        // Total real servidor: (2 * 14.90) + (1 * 22.40) = 29.80 + 22.40 = 52.20 EUR
        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Pedido registrado')
            ->assertSee('52,20 €')
            ->assertSee('Confirmar pedido por WhatsApp')
            ->assertSee('https://wa.me/34670800900?text=', false);

        [$savedOrder, $savedItems] = TenantContext::runFor($dist, function (): array {
            $order = CatalogOrder::with('items')
                ->where('delivery_zone', 'Palma · Sindicat')
                ->firstOrFail();

            return [$order, $order->items];
        });

        $this->assertSame($dist->getKey(), $savedOrder->tenant_id);
        $this->assertSame('52.20', (string) $savedOrder->subtotal);
        $this->assertSame('52.20', (string) $savedOrder->total);
        $this->assertCount(2, $savedItems);

        foreach ($savedItems as $item) {
            /** @var CatalogOrderItem $item */
            $this->assertSame($dist->getKey(), $item->tenant_id);
        }
    }

    public function test_order_rejects_zero_quantity_inactive_or_out_of_stock_products_with_clear_message(): void
    {
        $colmado = Tenant::where('slug', 'colmado-latino-palma')->firstOrFail();

        [$activeProduct, $inactiveProduct, $outOfStockProduct] = TenantContext::runFor($colmado, function (): array {
            $cat = CatalogCategory::firstOrFail();
            $active = CatalogProduct::where('sku', 'LAT-HPAN-1K')->firstOrFail();
            $inactive = CatalogProduct::create([
                'module_key' => Module::KEY_LATINOS,
                'category_id' => $cat->getKey(),
                'name' => 'Producto Descanso',
                'price' => 5.00,
                'stock_qty' => 10,
                'is_active' => false,
            ]);
            $noStock = CatalogProduct::create([
                'module_key' => Module::KEY_LATINOS,
                'category_id' => $cat->getKey(),
                'name' => 'Arepa Congelada Agotada',
                'price' => 4.50,
                'stock_qty' => 0,
                'is_active' => true,
            ]);

            return [$active, $inactive, $noStock];
        });

        // 1. Cantidad cero rechazada
        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $activeProduct->getKey(), 'quantity' => 0]],
            'customer_name' => 'Test Cantidad Cero',
            'customer_phone' => '661 111 222',
            'delivery_zone' => 'Palma',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
        ])->assertSessionHasErrors('items.0.quantity');

        // 2. Producto inactivo rechazado
        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $inactiveProduct->getKey(), 'quantity' => 1]],
            'customer_name' => 'Test Inactivo',
            'customer_phone' => '661 111 222',
            'delivery_zone' => 'Palma',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
        ])->assertSessionHasErrors('items');

        // 3. Producto sin stock rechazado
        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $outOfStockProduct->getKey(), 'quantity' => 1]],
            'customer_name' => 'Test Agotado',
            'customer_phone' => '661 111 222',
            'delivery_zone' => 'Palma',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
        ])->assertSessionHasErrors('items');
    }

    public function test_public_catalog_enforces_strict_tenant_isolation_for_categories_products_and_orders(): void
    {
        $otherLatino = Tenant::create([
            'name' => 'Mercado Andino Inca',
            'slug' => 'mercado-andino-inca',
            'email' => 'hola@andinoinca.test',
            'phone' => '971 505 800',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $otherLatino->activateModule(Module::where('key', Module::KEY_LATINOS)->firstOrFail());

        $otherProduct = TenantContext::runFor($otherLatino, function (): CatalogProduct {
            $cat = CatalogCategory::create([
                'module_key' => Module::KEY_LATINOS,
                'name' => 'Sección Privada Inca',
                'sort_order' => 1,
                'is_active' => true,
            ]);

            return CatalogProduct::create([
                'module_key' => Module::KEY_LATINOS,
                'category_id' => $cat->getKey(),
                'name' => 'Tamal Exclusivo Inca',
                'price' => 4.80,
                'stock_qty' => 25,
                'is_active' => true,
            ]);
        });

        // Colmado Latino no ve categorías ni productos de Inca
        $this->get('/l/colmado-latino-palma')
            ->assertOk()
            ->assertSee('Harina de Maíz Precocida Blanca')
            ->assertDontSee('Sección Privada Inca')
            ->assertDontSee('Tamal Exclusivo Inca');

        // Inca no ve categorías ni productos de Colmado Latino
        $this->get('/l/mercado-andino-inca')
            ->assertOk()
            ->assertSee('Sección Privada Inca')
            ->assertSee('Tamal Exclusivo Inca')
            ->assertDontSee('Harina de Maíz Precocida Blanca');

        // Pedido con producto de otro tenant rechazado
        $this->post('/l/colmado-latino-palma/pedido', [
            'items' => [['product_id' => $otherProduct->getKey(), 'quantity' => 1]],
            'customer_name' => 'Intento Cruzado',
            'customer_phone' => '699 222 333',
            'delivery_zone' => 'Palma',
            'delivery_slot' => 'Mañana (09:30 - 13:30)',
        ])->assertSessionHasErrors('items');

        // Confirmación de pedido ajeno devuelve 404
        $this->get('/l/mercado-andino-inca/pedido/PDL-PLM001')
            ->assertNotFound();
    }

    public function test_latinos_owner_can_access_profile_and_products_isolated(): void
    {
        $mateo = User::where('email', 'mateo@colmadolatino.test')->firstOrFail();

        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública');

        $this->actingAs($mateo)
            ->get('/app/colmado-latino-palma/catalog-products')
            ->assertOk()
            ->assertSee('Harina de Maíz Precocida Blanca')
            ->assertDontSee('Agua Mineral Vidrio 500ml');
    }

    public function test_distribuidora_owner_can_access_profile_and_products_isolated(): void
    {
        $rafa = User::where('email', 'rafa@distbaleares.test')->firstOrFail();

        $this->actingAs($rafa)
            ->get('/app/distribuciones-baleares/profile')
            ->assertOk()
            ->assertSee('Portada y galería de la web pública');

        $this->actingAs($rafa)
            ->get('/app/distribuciones-baleares/catalog-products')
            ->assertOk()
            ->assertSee('Agua Mineral Vidrio 500ml')
            ->assertDontSee('Harina de Maíz Precocida Blanca');
    }
}
