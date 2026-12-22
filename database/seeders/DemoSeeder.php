<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\CashflowMovement;
use App\Models\CatalogCategory;
use App\Models\CatalogOrder;
use App\Models\CatalogOrderItem;
use App\Models\CatalogProduct;
use App\Models\CatalogSetting;
use App\Models\Contract;
use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\NailSpecialist;
use App\Models\PortfolioProject;
use App\Models\QuoteRequest;
use App\Models\RestaurantCategory;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\RestaurantTable;
use App\Models\ServicePackage;
use App\Models\SportsCourt;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\DemoImages;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            throw new RuntimeException(
                'DemoSeeder solo puede ejecutarse en entornos local, staging o testing. Está bloqueado en producción.'
            );
        }

        // Contraseña configurable por variable de entorno en local/staging; nunca fija en el código
        $demoPassword = (string) env('DEMO_USER_PASSWORD', '');
        $hashedDemoPassword = Hash::make($demoPassword !== '' ? $demoPassword : Str::random(32));

        // 1. Cuentas de desarrollo/pruebas (solo fuera de producción)
        if (! User::where('email', 'admin@prodigitalmallorca.com')->exists()) {
            User::create([
                'email' => 'admin@prodigitalmallorca.com',
                'name' => 'Administrador ProDigital',
                'password' => $hashedDemoPassword,
                'is_superadmin' => true,
                'is_sales' => true,
            ]);
        }

        User::updateOrCreate(
            ['email' => 'comercial@prodigitalmallorca.com'],
            [
                'name' => 'Equipo Comercial Mallorca',
                'password' => $hashedDemoPassword,
                'is_superadmin' => false,
                'is_sales' => true,
            ]
        );

        // 2. Recuperar catálogo de módulos base
        $barberiaModule = Module::where('key', Module::KEY_BARBERIA)->firstOrFail();
        $nailsModule = Module::where('key', Module::KEY_NAILS)->firstOrFail();
        $pistasModule = Module::where('key', Module::KEY_PISTAS)->firstOrFail();
        $restauranteModule = Module::where('key', Module::KEY_RESTAURANTE)->firstOrFail();
        $latinosModule = Module::where('key', Module::KEY_LATINOS)->firstOrFail();
        $distribuidoraModule = Module::where('key', Module::KEY_DISTRIBUIDORA)->firstOrFail();
        $reformasModule = Module::where('key', Module::KEY_REFORMAS)->firstOrFail();
        $limpiezaModule = Module::where('key', Module::KEY_LIMPIEZA)->firstOrFail();
        $tesoreriaModule = Module::where('key', Module::KEY_TESORERIA)->firstOrFail();

        $nextWorkday = $this->nextBusinessDay(now());
        $secondWorkday = $this->nextBusinessDay($nextWorkday->copy()->addDay());

        // 3. Negocio piloto de prueba — Barbería Tramuntana (Palma Centro)
        $tramuntanaOwner = User::updateOrCreate(
            ['email' => 'marc@tramuntana.test'],
            ['name' => 'Marc Soler', 'password' => $hashedDemoPassword, 'is_superadmin' => false]
        );
        $tramuntana = Tenant::updateOrCreate(
            ['slug' => 'barberia-tramuntana'],
            [
                'name' => 'Barbería Tramuntana',
                'nif' => 'B16501234',
                'email' => 'marc@tramuntana.test',
                'phone' => '971 210 410',
                'brand_color' => '#1B4332',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => false,
                'stripe_customer_id' => 'cus_demo_tramuntana',
                'subscription_status' => 'active',
            ]
        );
        $tramuntana->ensureCalendarToken();
        $tramuntana->users()->syncWithoutDetaching([$tramuntanaOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(
            ['tenant_id' => $tramuntana->getKey(), 'module_id' => $barberiaModule->getKey()],
            ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(20)]
        );

        TenantContext::runFor($tramuntana, function () use ($tramuntana, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_tramuntana_001'],
                ['tenant_id' => $tramuntana->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(20), 'pdf_url' => url('/storage/contracts/ys_demo_tramuntana_001.pdf')]
            );
            $marc = Barber::firstOrCreate(['name' => 'Marc Soler'], ['specialty' => 'Corte clásico a tijera y navaja', 'is_active' => true]);
            $joan = Barber::firstOrCreate(['name' => 'Joan Ripoll'], ['specialty' => 'Degradados y arreglo de barba', 'is_active' => true]);

            $corteClasico = BarberService::firstOrCreate(['name' => 'Corte Clásico'], ['duration_minutes' => 30, 'price' => 22.00, 'is_active' => true]);
            $corteBarba = BarberService::firstOrCreate(['name' => 'Corte y Arreglo de Barba'], ['duration_minutes' => 45, 'price' => 32.00, 'is_active' => true]);
            BarberService::firstOrCreate(['name' => 'Afeitado Tradicional a Navaja'], ['duration_minutes' => 30, 'price' => 20.00, 'is_active' => true]);
            BarberService::firstOrCreate(['name' => 'Perfilado de Barba'], ['duration_minutes' => 20, 'price' => 15.00, 'is_active' => true]);

            $c1 = Customer::firstOrCreate(['phone' => '611 200 301'], ['name' => 'Jaume Oliver', 'email' => 'jaume.oliver@ejemplo.es', 'notes' => 'Prefiere degradado medio.']);
            $c2 = Customer::firstOrCreate(['phone' => '611 200 302'], ['name' => 'Biel Rosselló', 'email' => 'biel.rossello@ejemplo.es', 'notes' => 'Barba perfilada a navaja.']);
            $c3 = Customer::firstOrCreate(['phone' => '611 200 303'], ['name' => 'Mateu Vallespir', 'email' => null, 'notes' => 'Cliente habitual de mañanas.']);

            Appointment::firstOrCreate(['booking_code' => 'PD-TRM001'], ['barber_id' => $marc->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '10:00:00', 'service_id' => $corteClasico->getKey(), 'customer_id' => $c1->getKey(), 'end_time' => '10:30:00', 'status' => Appointment::STATUS_CONFIRMED]);
            Appointment::firstOrCreate(['booking_code' => 'PD-TRM002'], ['barber_id' => $joan->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '11:00:00', 'service_id' => $corteBarba->getKey(), 'customer_id' => $c2->getKey(), 'end_time' => '11:45:00', 'status' => Appointment::STATUS_CONFIRMED]);
            Appointment::firstOrCreate(['booking_code' => 'PD-TRM003'], ['barber_id' => $marc->getKey(), 'date' => $secondWorkday->format('Y-m-d'), 'start_time' => '16:30:00', 'service_id' => $corteClasico->getKey(), 'customer_id' => $c3->getKey(), 'end_time' => '17:00:00', 'status' => Appointment::STATUS_CONFIRMED]);
        });

        // 4. Negocio piloto de prueba — Salón Santa Catalina
        $catalinaOwner = User::updateOrCreate(
            ['email' => 'pau@santacatalina.test'],
            ['name' => 'Pau Nadal', 'password' => $hashedDemoPassword, 'is_superadmin' => false]
        );
        $catalina = Tenant::updateOrCreate(
            ['slug' => 'salon-santa-catalina'],
            [
                'name' => 'Salón Santa Catalina',
                'nif' => 'B16509876',
                'email' => 'pau@santacatalina.test',
                'phone' => '971 458 920',
                'brand_color' => '#1E293B',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => false,
                'stripe_customer_id' => 'cus_demo_santacatalina',
                'subscription_status' => 'active',
            ]
        );
        $catalina->ensureCalendarToken();
        $catalina->users()->syncWithoutDetaching([$catalinaOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(
            ['tenant_id' => $catalina->getKey(), 'module_id' => $barberiaModule->getKey()],
            ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(12)]
        );

        TenantContext::runFor($catalina, function () use ($catalina, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_catalina_001'],
                ['tenant_id' => $catalina->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(12), 'pdf_url' => url('/storage/contracts/ys_demo_catalina_001.pdf')]
            );
            $pau = Barber::firstOrCreate(['name' => 'Pau Nadal'], ['specialty' => 'Estilismo masculino y tijera', 'is_active' => true]);
            $tomeu = Barber::firstOrCreate(['name' => 'Tomeu Ferrer'], ['specialty' => 'Skin fade y diseño de barba', 'is_active' => true]);
            $corteEditorial = BarberService::firstOrCreate(['name' => 'Corte Editorial'], ['duration_minutes' => 35, 'price' => 25.00, 'is_active' => true]);
            $ritualBarba = BarberService::firstOrCreate(['name' => 'Ritual Barba con Toalla Caliente'], ['duration_minutes' => 30, 'price' => 19.00, 'is_active' => true]);
            BarberService::firstOrCreate(['name' => 'Pack Corte y Ritual Completo'], ['duration_minutes' => 60, 'price' => 40.00, 'is_active' => true]);
            $sc1 = Customer::firstOrCreate(['phone' => '622 400 810'], ['name' => 'Andreu Gelabert', 'email' => 'andreu.gelabert@ejemplo.es', 'notes' => 'Corte textura superior.']);
            $sc2 = Customer::firstOrCreate(['phone' => '622 400 811'], ['name' => 'Lluc Canyelles', 'email' => 'lluc.canyelles@ejemplo.es', 'notes' => 'Alergia a loción mentolada.']);
            Appointment::firstOrCreate(['booking_code' => 'PD-CAT001'], ['barber_id' => $pau->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '10:30:00', 'service_id' => $corteEditorial->getKey(), 'customer_id' => $sc1->getKey(), 'end_time' => '11:05:00', 'status' => Appointment::STATUS_CONFIRMED]);
            Appointment::firstOrCreate(['booking_code' => 'PD-CAT002'], ['barber_id' => $tomeu->getKey(), 'date' => $secondWorkday->format('Y-m-d'), 'start_time' => '17:00:00', 'service_id' => $ritualBarba->getKey(), 'customer_id' => $sc2->getKey(), 'end_time' => '17:30:00', 'status' => Appointment::STATUS_CONFIRMED]);
        });

        // 5. Demo Nails: Atelier Uñas Palma (+ Tesorería)
        $nailsOwner = User::updateOrCreate(['email' => 'clara@atelierunas.test'], ['name' => 'Clara Muntaner', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $atelierNails = Tenant::updateOrCreate(
            ['slug' => 'atelier-unas-palma'],
            [
                'name' => 'Atelier Uñas Palma',
                'nif' => 'B16520111',
                'email' => 'clara@atelierunas.test',
                'phone' => '971 712 340',
                'brand_color' => '#9E5E54',
                'hero_title' => 'Manicura de autor, acrílico y nail art en Palma',
                'hero_subtitle' => 'Explora nuestra carta de tratamientos, elige a tu especialista y reserva tu turno online al instante. Atención puntual en el centro de Palma y confirmación directa por WhatsApp.',
                'hero_image_path' => DemoImages::install('nails'),
                'address' => 'Av. de Jaume III, 19 · Palma de Mallorca',
                'opening_hours' => 'Lun–Sáb · 09:30 – 14:00 · 15:30 – 20:00',
                'whatsapp_phone' => '633 110 340',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_atelier_unas',
                'subscription_status' => 'active',
            ]
        );
        $atelierNails->ensureCalendarToken();
        $atelierNails->users()->syncWithoutDetaching([$nailsOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $atelierNails->getKey(), 'module_id' => $nailsModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(10)]);
        TenantModule::updateOrCreate(['tenant_id' => $atelierNails->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(10)]);

        TenantContext::runFor($atelierNails, function () use ($atelierNails, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_nails_001'], ['tenant_id' => $atelierNails->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(10), 'pdf_url' => url('/storage/contracts/ys_demo_nails_001.pdf')]);
            $clara = NailSpecialist::firstOrCreate(['name' => 'Clara Muntaner'], ['specialty' => 'Manicura rusa y refuerzo BIAB', 'is_active' => true]);
            $sofia = NailSpecialist::firstOrCreate(['name' => 'Sofía Riera'], ['specialty' => 'Acrílico estructural y Nail Art minimalista', 'is_active' => true]);
            NailSpecialist::firstOrCreate(['name' => 'Valeria Pons'], ['specialty' => 'Pedicura spa y cuidado de uña natural', 'is_active' => true]);
            $manicura = NailService::firstOrCreate(['name' => 'Manicura Rusa Semipermanente'], ['category' => NailService::CATEGORY_MANICURA, 'duration_minutes' => 60, 'price' => 34.00, 'is_active' => true]);
            NailService::firstOrCreate(['name' => 'Refuerzo BIAB + Color Nude'], ['category' => NailService::CATEGORY_MANICURA, 'duration_minutes' => 75, 'price' => 44.00, 'is_active' => true]);
            $pedicura = NailService::firstOrCreate(['name' => 'Pedicura Spa Completa'], ['category' => NailService::CATEGORY_PEDICURA, 'duration_minutes' => 60, 'price' => 42.00, 'is_active' => true]);
            NailService::firstOrCreate(['name' => 'Extensión Acrílico Natural'], ['category' => NailService::CATEGORY_ACRILICO, 'duration_minutes' => 90, 'price' => 58.00, 'is_active' => true]);
            NailService::firstOrCreate(['name' => 'Relleno Acrílico + Semipermanente'], ['category' => NailService::CATEGORY_ACRILICO, 'duration_minutes' => 75, 'price' => 46.00, 'is_active' => true]);
            NailService::firstOrCreate(['name' => 'Diseño Nail Art Editorial'], ['category' => NailService::CATEGORY_NAIL_ART, 'duration_minutes' => 30, 'price' => 18.00, 'is_active' => true]);
            $nc1 = Customer::firstOrCreate(['phone' => '633 110 401'], ['name' => 'Marta Bonet', 'email' => 'marta.bonet@ejemplo.es', 'notes' => 'Alergia a acetona pura.']);
            $nc2 = Customer::firstOrCreate(['phone' => '633 110 402'], ['name' => 'Aina Mascaró', 'email' => 'aina.mascaro@ejemplo.es', 'notes' => 'Prefiere tonos neutros.']);
            NailAppointment::firstOrCreate(['booking_code' => 'PDN-PLM001'], ['specialist_id' => $clara->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '10:00:00', 'service_id' => $manicura->getKey(), 'customer_id' => $nc1->getKey(), 'end_time' => '11:00:00', 'status' => NailAppointment::STATUS_CONFIRMED, 'notes' => 'Nota interna sensible: piel muy reactiva']);
            NailAppointment::firstOrCreate(['booking_code' => 'PDN-PLM002'], ['specialist_id' => $sofia->getKey(), 'date' => $secondWorkday->format('Y-m-d'), 'start_time' => '16:00:00', 'service_id' => $pedicura->getKey(), 'customer_id' => $nc2->getKey(), 'end_time' => '17:00:00', 'status' => NailAppointment::STATUS_CONFIRMED]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 101], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Caja semanal manicura y pedicura', 'amount' => 1420.00, 'movement_date' => now()->startOfMonth()->addDays(2)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CARD]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 102], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Proveedores', 'concept' => 'Reposición esmaltes y material desechable', 'amount' => 285.50, 'movement_date' => now()->startOfMonth()->addDays(3)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
        });

        // 6. Demo Pistas: Club Pistas Marratxí (+ Tesorería)
        $pistasOwner = User::updateOrCreate(['email' => 'xisco@pistasmarratxi.test'], ['name' => 'Xisco Coll', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $clubPistas = Tenant::updateOrCreate(
            ['slug' => 'club-pistas-marratxi'],
            [
                'name' => 'Club Pistas Marratxí',
                'nif' => 'B16520222',
                'email' => 'xisco@pistasmarratxi.test',
                'phone' => '971 604 880',
                'brand_color' => '#16A34A',
                'hero_title' => 'Reserva tu pista de pádel, Fútbol 5 o Fútbol 7 en segundos',
                'hero_subtitle' => 'Césped de última generación, iluminación LED profesional y parking gratuito en Marratxí. Elige pista, fecha y franja de 60 minutos sin llamadas ni esperas.',
                'hero_image_path' => DemoImages::install('pistas'),
                'address' => 'Camí de Sa Cabana, 42 · Polígono Marratxí, Mallorca',
                'opening_hours' => 'Lun–Dom · 08:00 – 22:00 · Iluminación LED nocturna',
                'whatsapp_phone' => '644 604 880',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_pistas_marratxi',
                'subscription_status' => 'active',
            ]
        );
        $clubPistas->ensureCalendarToken();
        $clubPistas->users()->syncWithoutDetaching([$pistasOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $clubPistas->getKey(), 'module_id' => $pistasModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(9)]);
        TenantModule::updateOrCreate(['tenant_id' => $clubPistas->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(9)]);

        TenantContext::runFor($clubPistas, function () use ($clubPistas, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_pistas_001'], ['tenant_id' => $clubPistas->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(9), 'pdf_url' => url('/storage/contracts/ys_demo_pistas_001.pdf')]);
            $padel1 = SportsCourt::firstOrCreate(['name' => 'Pista Pádel 1 Panorámica'], ['sport_type' => SportsCourt::SPORT_PADEL, 'surface' => 'Césped azul WPT', 'hourly_rate' => 24.00, 'is_covered' => true, 'is_active' => true]);
            SportsCourt::firstOrCreate(['name' => 'Pista Pádel 2 Exterior'], ['sport_type' => SportsCourt::SPORT_PADEL, 'surface' => 'Césped fibrilado', 'hourly_rate' => 20.00, 'is_covered' => false, 'is_active' => true]);
            SportsCourt::firstOrCreate(['name' => 'Pista Pádel 3 Semicubierta'], ['sport_type' => SportsCourt::SPORT_PADEL, 'surface' => 'Césped monofilamento', 'hourly_rate' => 22.00, 'is_covered' => true, 'is_active' => true]);
            $futbol7 = SportsCourt::firstOrCreate(['name' => 'Campo Fútbol 7 Norte'], ['sport_type' => SportsCourt::SPORT_FUTBOL_7, 'surface' => 'Césped FIFA Pro', 'hourly_rate' => 65.00, 'is_covered' => false, 'is_active' => true]);
            SportsCourt::firstOrCreate(['name' => 'Campo Fútbol 7 Sur LED'], ['sport_type' => SportsCourt::SPORT_FUTBOL_7, 'surface' => 'Césped FIFA Quality Pro', 'hourly_rate' => 68.00, 'is_covered' => false, 'is_active' => true]);
            SportsCourt::firstOrCreate(['name' => 'Pista Fútbol 5 Indoor'], ['sport_type' => SportsCourt::SPORT_FUTBOL_5, 'surface' => 'Césped sintético', 'hourly_rate' => 48.00, 'is_covered' => true, 'is_active' => true]);
            $pc1 = Customer::firstOrCreate(['phone' => '644 300 710'], ['name' => 'David Ramis', 'email' => 'david.ramis@ejemplo.es', 'notes' => 'Liga semanal de pádel.']);
            $pc2 = Customer::firstOrCreate(['phone' => '644 300 711'], ['name' => 'Sergi Llabrés', 'email' => 'sergi.llabres@ejemplo.es', 'notes' => 'Capitán equipo jueves.']);
            CourtBooking::firstOrCreate(['booking_code' => 'PDP-MRX001'], ['court_id' => $padel1->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '18:00:00', 'customer_id' => $pc1->getKey(), 'end_time' => '19:00:00', 'total_price' => 24.00, 'status' => CourtBooking::STATUS_CONFIRMED]);
            CourtBooking::firstOrCreate(['booking_code' => 'PDP-MRX002'], ['court_id' => $futbol7->getKey(), 'date' => $secondWorkday->format('Y-m-d'), 'start_time' => '20:00:00', 'customer_id' => $pc2->getKey(), 'end_time' => '21:00:00', 'total_price' => 65.00, 'status' => CourtBooking::STATUS_CONFIRMED]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 201], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Alquiler pistas pádel y fútbol semana 1', 'amount' => 2860.00, 'movement_date' => now()->startOfMonth()->addDays(4)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CARD]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 202], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Suministros', 'concept' => 'Iluminación LED pistas y agua', 'amount' => 490.00, 'movement_date' => now()->startOfMonth()->addDays(5)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_SEPA]);
        });

        // 7. Demo Restaurante: Bistró Santa Catalina (+ Tesorería)
        $restauranteOwner = User::updateOrCreate(['email' => 'maria@bistrosantacatalina.test'], ['name' => 'Maria Alcover', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $bistro = Tenant::updateOrCreate(
            ['slug' => 'bistro-santa-catalina'],
            [
                'name' => 'Bistró Santa Catalina',
                'nif' => 'B16520333',
                'email' => 'maria@bistrosantacatalina.test',
                'phone' => '971 289 510',
                'brand_color' => '#C8A45E',
                'hero_title' => 'Cocina de mercado, brasa y producto local en Santa Catalina',
                'hero_subtitle' => 'Consulta nuestra carta digital con filtros de alérgenos al instante y reserva tu mesa en sala o terraza sin llamadas.',
                'hero_image_path' => DemoImages::install('restaurante'),
                'address' => 'Carrer de Sant Magí, 42 · Santa Catalina, Palma de Mallorca',
                'opening_hours' => 'Mar–Dom · Comidas 13:00 – 15:30 · Cenas 20:00 – 22:30',
                'whatsapp_phone' => '655 820 510',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_bistro_catalina',
                'subscription_status' => 'active',
            ]
        );
        $bistro->ensureCalendarToken();
        $bistro->users()->syncWithoutDetaching([$restauranteOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $bistro->getKey(), 'module_id' => $restauranteModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(7)]);
        TenantModule::updateOrCreate(['tenant_id' => $bistro->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(7)]);

        TenantContext::runFor($bistro, function () use ($bistro, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_restaurante_001'], ['tenant_id' => $bistro->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(7), 'pdf_url' => url('/storage/contracts/ys_demo_restaurante_001.pdf')]);
            $entrantes = RestaurantCategory::firstOrCreate(['name' => 'Entrantes de Mercado'], ['sort_order' => 1, 'is_active' => true]);
            $principales = RestaurantCategory::firstOrCreate(['name' => 'Arroces y Principales'], ['sort_order' => 2, 'is_active' => true]);
            $postres = RestaurantCategory::firstOrCreate(['name' => 'Postres de la Casa'], ['sort_order' => 3, 'is_active' => true]);
            $bodega = RestaurantCategory::firstOrCreate(['name' => 'Bodega y Bebidas'], ['sort_order' => 4, 'is_active' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Coca de Trampó Mallorquín'], ['category_id' => $entrantes->getKey(), 'description' => 'Masa artesanal de aceite de oliva con pimiento rojo, tomate de ramallet y cebolla.', 'price' => 11.50, 'allergens' => ['gluten'], 'is_vegetarian' => true, 'is_gluten_free' => false, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Tartar de Tomate Ramallet y Aguacate'], ['category_id' => $entrantes->getKey(), 'description' => 'Con alcaparras de Campos, aceite de oliva virgen extra y flor de sal d\'Es Trenc.', 'price' => 13.00, 'allergens' => [], 'is_vegetarian' => true, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Pulpo a la Brasa con Patató de Sa Pobla'], ['category_id' => $entrantes->getKey(), 'description' => 'Pata de pulpo asada sobre brasa de encina, emulsión de pimentón tap de cortí y aceite de oliva.', 'price' => 19.50, 'allergens' => ['moluscos'], 'is_vegetarian' => false, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Arroz Seco de Gamba Roja de Sóller'], ['category_id' => $principales->getKey(), 'description' => 'Elaborado con fumet de pescado de roca y alioli suave.', 'price' => 26.50, 'allergens' => ['crustaceos', 'pescado', 'huevo'], 'is_vegetarian' => false, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Lubina Salvaje a la Brasa'], ['category_id' => $principales->getKey(), 'description' => 'Acompañada de verduras de temporada asadas al carbón.', 'price' => 24.00, 'allergens' => ['pescado'], 'is_vegetarian' => false, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Solomillo de Ternera Mallorquina a la Brasa'], ['category_id' => $principales->getKey(), 'description' => 'Corte madurado 30 días con chalotas glaseadas y jugo de hierbas de la Serra.', 'price' => 28.00, 'allergens' => [], 'is_vegetarian' => false, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Gató de Almendra Mallorquina'], ['category_id' => $postres->getKey(), 'description' => 'Bizcocho tradicional sin harina de trigo servido con helado artesano de almendra.', 'price' => 7.50, 'allergens' => ['frutos_secos', 'huevo', 'lacteos'], 'is_vegetarian' => true, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Tarta Cremosa de Queso Mahonés'], ['category_id' => $postres->getKey(), 'description' => 'Horneada cada mañana con queso curado de Menorca y mermelada de higos.', 'price' => 8.00, 'allergens' => ['lacteos', 'huevo', 'gluten'], 'is_vegetarian' => true, 'is_gluten_free' => false, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Vino Blanco Binissalem D.O. (Copa)'], ['category_id' => $bodega->getKey(), 'description' => 'Prensal Blanc fresco con notas cítricas y salinas de Mallorca.', 'price' => 5.50, 'allergens' => ['sulfitos'], 'is_vegetarian' => true, 'is_gluten_free' => true, 'is_available' => true]);
            RestaurantDish::firstOrCreate(['name' => 'Limonada Artesanal de Sóller'], ['category_id' => $bodega->getKey(), 'description' => 'Limones recién exprimidos del valle de Sóller con hierbabuena fresca.', 'price' => 4.20, 'allergens' => [], 'is_vegetarian' => true, 'is_gluten_free' => true, 'is_available' => true]);
            $mesaTerraza = RestaurantTable::firstOrCreate(['name' => 'Terraza 01'], ['capacity' => 4, 'zone' => RestaurantTable::ZONE_TERRAZA, 'is_active' => true]);
            RestaurantTable::firstOrCreate(['name' => 'Terraza 02'], ['capacity' => 2, 'zone' => RestaurantTable::ZONE_TERRAZA, 'is_active' => true]);
            $mesaInterior = RestaurantTable::firstOrCreate(['name' => 'Sala 01'], ['capacity' => 6, 'zone' => RestaurantTable::ZONE_INTERIOR, 'is_active' => true]);
            RestaurantTable::firstOrCreate(['name' => 'Sala 02'], ['capacity' => 4, 'zone' => RestaurantTable::ZONE_INTERIOR, 'is_active' => true]);
            $rc1 = Customer::firstOrCreate(['phone' => '655 820 190'], ['name' => 'Elena Vidal', 'email' => 'elena.vidal@ejemplo.es', 'notes' => 'Celíaca en la mesa.']);
            $rc2 = Customer::firstOrCreate(['phone' => '655 820 191'], ['name' => 'Jordi Seguí', 'email' => 'jordi.segui@ejemplo.es', 'notes' => 'Aniversario.']);
            RestaurantReservation::firstOrCreate(['booking_code' => 'PDR-CAT001'], ['table_id' => $mesaTerraza->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'time_slot' => '20:30:00', 'customer_id' => $rc1->getKey(), 'party_size' => 4, 'zone_preference' => RestaurantReservation::ZONE_TERRAZA, 'status' => RestaurantReservation::STATUS_CONFIRMED, 'notes' => 'Nota sensible: intolerancia severa al gluten']);
            RestaurantReservation::firstOrCreate(['booking_code' => 'PDR-CAT002'], ['table_id' => $mesaInterior->getKey(), 'date' => $secondWorkday->format('Y-m-d'), 'time_slot' => '14:00:00', 'customer_id' => $rc2->getKey(), 'party_size' => 5, 'zone_preference' => RestaurantReservation::ZONE_INTERIOR, 'status' => RestaurantReservation::STATUS_CONFIRMED]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 301], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Caja servicio sala y terraza fin de semana', 'amount' => 4120.00, 'movement_date' => now()->startOfMonth()->addDays(4)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CARD]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 302], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Proveedores', 'concept' => 'Compra Mercapalma pescado y verdura', 'amount' => 1180.00, 'movement_date' => now()->startOfMonth()->addDays(5)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
        });

        // 8. Demo Latinos: Colmado Latino Palma (+ Tesorería)
        $latinosOwner = User::updateOrCreate(['email' => 'mateo@colmadolatino.test'], ['name' => 'Mateo Ramírez', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $colmado = Tenant::updateOrCreate(
            ['slug' => 'colmado-latino-palma'],
            [
                'name' => 'Colmado Latino Palma',
                'nif' => 'B16530111',
                'email' => 'mateo@colmadolatino.test',
                'phone' => '971 245 610',
                'brand_color' => '#C84B31',
                'hero_title' => 'Auténticos productos latinos en Palma con pedido rápido por WhatsApp',
                'hero_subtitle' => 'Harinas, quesos frescos, congelados, café de origen y salsas de despensa. Añade al carrito sin registro y confirma la entrega en Mallorca.',
                'address' => 'Carrer de Pere Garau, 34 · Palma de Mallorca',
                'opening_hours' => 'Lun–Sáb · 09:30 – 14:00 · 16:30 – 20:30',
                'whatsapp_phone' => '661 440 610',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_colmado_latino',
                'subscription_status' => 'active',
            ]
        );
        $colmado->ensureCalendarToken();
        $colmado->users()->syncWithoutDetaching([$latinosOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $colmado->getKey(), 'module_id' => $latinosModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(6)]);
        TenantModule::updateOrCreate(['tenant_id' => $colmado->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(6)]);

        TenantContext::runFor($colmado, function () use ($colmado): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_latinos_001'], ['tenant_id' => $colmado->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(6), 'pdf_url' => url('/storage/contracts/ys_demo_latinos_001.pdf')]);
            $harinas = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_LATINOS, 'name' => 'Harinas y Despensa'], ['sort_order' => 1, 'is_active' => true]);
            $bebidas = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_LATINOS, 'name' => 'Bebidas y Café'], ['sort_order' => 2, 'is_active' => true]);
            $frescos = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_LATINOS, 'name' => 'Quesos y Congelados'], ['sort_order' => 3, 'is_active' => true]);

            $harinaPan = CatalogProduct::firstOrCreate(['sku' => 'LAT-HPAN-1K'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $harinas->getKey(), 'name' => 'Harina de Maíz Precocida Blanca', 'description' => 'Ideal para arepas, empanadas y hallacas.', 'unit_label' => 'Paquete 1 kg', 'price' => 3.40, 'promo_price' => 2.95, 'is_weekly_offer' => true, 'stock_qty' => 65, 'is_active' => true]);
            $cafe = CatalogProduct::firstOrCreate(['sku' => 'LAT-CAF-500'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $bebidas->getKey(), 'name' => 'Café Colombiano Tueste Medio', 'description' => 'Molido tradicional 100% arábica de origen.', 'unit_label' => 'Paquete 500 g', 'price' => 8.90, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 40, 'is_active' => true]);
            $queso = CatalogProduct::firstOrCreate(['sku' => 'LAT-QCO-400'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $frescos->getKey(), 'name' => 'Queso Costeño Fresco', 'description' => 'Elaboración artesanal en bloque para rallar o freír.', 'unit_label' => 'Pieza 400 g', 'price' => 6.20, 'promo_price' => 5.50, 'is_weekly_offer' => true, 'stock_qty' => 28, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'LAT-PAN-500'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $harinas->getKey(), 'name' => 'Panela Granulada Artesanal', 'description' => 'Azúcar de caña sin refinar.', 'unit_label' => 'Bolsa 500 g', 'price' => 3.10, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 45, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'LAT-TEQ-12'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $frescos->getKey(), 'name' => 'Tequeños de Queso Artesanales', 'description' => 'Bandeja congelada lista para freír u hornear.', 'unit_label' => 'Bandeja 12 uds', 'price' => 7.90, 'promo_price' => 6.95, 'is_weekly_offer' => true, 'stock_qty' => 32, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'LAT-AJI-290'], ['module_key' => Module::KEY_LATINOS, 'category_id' => $harinas->getKey(), 'name' => 'Pasta de Ají Amarillo Peruano', 'description' => 'Base aromática para causa limeña, ají de gallina y salsas.', 'unit_label' => 'Frasco 290 g', 'price' => 4.20, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 38, 'is_active' => true]);

            $cust = Customer::firstOrCreate(['phone' => '661 440 201'], ['name' => 'Camila Torres', 'email' => 'camila.torres@ejemplo.es']);
            $order = CatalogOrder::firstOrCreate(['order_code' => 'PDL-PLM001'], ['module_key' => Module::KEY_LATINOS, 'customer_id' => $cust->getKey(), 'delivery_zone' => 'Palma · Pere Garau', 'delivery_slot' => 'Tarde (16:30 - 20:30)', 'subtotal' => 17.35, 'total' => 17.35, 'status' => CatalogOrder::STATUS_CONFIRMED]);
            CatalogOrderItem::firstOrCreate(['order_id' => $order->getKey(), 'product_id' => $harinaPan->getKey()], ['product_name' => $harinaPan->name, 'quantity' => 2, 'unit_price' => 2.95, 'line_total' => 5.90]);
            CatalogOrderItem::firstOrCreate(['order_id' => $order->getKey(), 'product_id' => $cafe->getKey()], ['product_name' => $cafe->name, 'quantity' => 1, 'unit_price' => 8.90, 'line_total' => 8.90]);
            CatalogOrderItem::firstOrCreate(['order_id' => $order->getKey(), 'product_id' => $queso->getKey()], ['product_name' => $queso->name, 'quantity' => 1, 'unit_price' => 5.50, 'line_total' => 5.50]);

            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 401], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Pedidos', 'concept' => 'Ventas mostrador y reparto Pere Garau', 'amount' => 1950.00, 'movement_date' => now()->startOfMonth()->addDays(2)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CASH]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 402], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Proveedores', 'concept' => 'Importador alimentación latina', 'amount' => 840.25, 'movement_date' => now()->startOfMonth()->addDays(3)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
        });

        // 9. Demo Distribuidora: Distribuciones Baleares 24h (+ Tesorería)
        $distOwner = User::updateOrCreate(['email' => 'rafa@distbaleares.test'], ['name' => 'Rafa Obrador', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $dist = Tenant::updateOrCreate(
            ['slug' => 'distribuciones-baleares'],
            [
                'name' => 'Distribuciones Baleares 24h',
                'nif' => 'B16530222',
                'email' => 'rafa@distbaleares.test',
                'phone' => '971 431 900',
                'brand_color' => '#EA580C',
                'hero_title' => 'Suministros para hostelería y comercio con reparto 24h en Mallorca',
                'hero_subtitle' => 'Consulta stock real en almacén, aprovecha las ofertas de la semana y tramita tu pedido sin registro con confirmación por WhatsApp.',
                'address' => 'Polígono Son Castelló · C/ Gremi Fusters, 22 · Palma',
                'opening_hours' => 'Lun–Sáb · 07:30 – 19:00 · Reparto 24h Mallorca',
                'whatsapp_phone' => '670 800 900',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_dist_baleares',
                'subscription_status' => 'active',
            ]
        );
        $dist->ensureCalendarToken();
        $dist->users()->syncWithoutDetaching([$distOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $dist->getKey(), 'module_id' => $distribuidoraModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(5)]);
        TenantModule::updateOrCreate(['tenant_id' => $dist->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(5)]);

        TenantContext::runFor($dist, function () use ($dist): void {
            CatalogSetting::updateOrCreate(
                ['module_key' => Module::KEY_DISTRIBUIDORA],
                [
                    'delivery_enabled' => true,
                    'delivery_slots' => [
                        'Reparto 24h · Mañana (08:30 - 13:30)',
                        'Reparto 24h · Tarde (15:00 - 19:00)',
                    ],
                    'pickup_enabled' => true,
                    'pickup_label' => 'Recogida en almacén Son Castelló',
                    'delivery_fee' => null,
                    'free_delivery_from' => null,
                    'min_order_amount' => null,
                    'payment_methods' => [CatalogSetting::PAYMENT_EFECTIVO],
                ]
            );
            Contract::updateOrCreate(['external_id' => 'ys_demo_dist_001'], ['tenant_id' => $dist->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(5), 'pdf_url' => url('/storage/contracts/ys_demo_dist_001.pdf')]);
            $bebidasHost = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_DISTRIBUIDORA, 'name' => 'Bebidas Hostelería'], ['sort_order' => 1, 'is_active' => true]);
            $aceites = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_DISTRIBUIDORA, 'name' => 'Aceites y Conservas'], ['sort_order' => 2, 'is_active' => true]);
            $envases = CatalogCategory::firstOrCreate(['module_key' => Module::KEY_DISTRIBUIDORA, 'name' => 'Envases y Limpieza'], ['sort_order' => 3, 'is_active' => true]);

            $agua = CatalogProduct::firstOrCreate(['sku' => 'DIS-AGU-24'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $bebidasHost->getKey(), 'name' => 'Agua Mineral Vidrio 500ml', 'description' => 'Formato retornable para restauración y hoteles.', 'unit_label' => 'Caja 24 uds', 'price' => 16.80, 'promo_price' => 14.90, 'is_weekly_offer' => true, 'stock_qty' => 120, 'is_active' => true]);
            $aove = CatalogProduct::firstOrCreate(['sku' => 'DIS-AOVE-5L'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $aceites->getKey(), 'name' => 'Aceite Oliva Virgen Extra Mallorca', 'description' => 'Garrafa profesional cocina fría y acabados.', 'unit_label' => 'Garrafa 5 L', 'price' => 46.00, 'promo_price' => 41.50, 'is_weekly_offer' => true, 'stock_qty' => 35, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'DIS-TON-24'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $bebidasHost->getKey(), 'name' => 'Tónica Premium Mixer 200ml', 'description' => 'Pack profesional de barra.', 'unit_label' => 'Caja 24 uds', 'price' => 22.40, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 54, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'DIS-SRV-4000'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $envases->getKey(), 'name' => 'Servilletas Bar 20x20 2 Capas', 'description' => 'Celulosa blanca de alta absorción para cafeterías y bares.', 'unit_label' => 'Caja 4.000 uds', 'price' => 29.90, 'promo_price' => 25.90, 'is_weekly_offer' => true, 'stock_qty' => 48, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'DIS-DES-5L'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $envases->getKey(), 'name' => 'Desengrasante Profesional Planchas', 'description' => 'Fórmula concentrada de uso alimentario para cocinas industriales.', 'unit_label' => 'Garrafa 5 L', 'price' => 18.50, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 62, 'is_active' => true]);
            CatalogProduct::firstOrCreate(['sku' => 'DIS-VAS-500'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'category_id' => $envases->getKey(), 'name' => 'Vasos Café Take-Away Kraft 8oz', 'description' => 'Cartón doble pared reciclable con tapa opcional.', 'unit_label' => 'Pack 500 uds', 'price' => 34.00, 'promo_price' => null, 'is_weekly_offer' => false, 'stock_qty' => 24, 'is_active' => true]);

            $cust = Customer::firstOrCreate(['phone' => '670 800 310'], ['name' => 'Hotel Boutique Es Born', 'email' => 'compras@esborn.test']);
            $order = CatalogOrder::firstOrCreate(['order_code' => 'PDD-MRX001'], ['module_key' => Module::KEY_DISTRIBUIDORA, 'customer_id' => $cust->getKey(), 'delivery_zone' => 'Palma · Casco Antiguo', 'delivery_slot' => 'Reparto 24h · Mañana (08:30 - 13:30)', 'subtotal' => 157.50, 'total' => 157.50, 'status' => CatalogOrder::STATUS_PREPARING]);
            CatalogOrderItem::firstOrCreate(['order_id' => $order->getKey(), 'product_id' => $agua->getKey()], ['product_name' => $agua->name, 'quantity' => 5, 'unit_price' => 14.90, 'line_total' => 74.50]);
            CatalogOrderItem::firstOrCreate(['order_id' => $order->getKey(), 'product_id' => $aove->getKey()], ['product_name' => $aove->name, 'quantity' => 2, 'unit_price' => 41.50, 'line_total' => 83.00]);

            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 501], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Pedidos', 'concept' => 'Facturación reparto Horeca Palma', 'amount' => 6420.00, 'movement_date' => now()->startOfMonth()->addDays(3)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 502], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Alquiler', 'concept' => 'Nave logística Polígono Son Castelló', 'amount' => 1850.00, 'movement_date' => now()->startOfMonth()->addDays(1)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_SEPA]);
        });

        // 10. Demo Reformas: Reformas Serra Mallorca (+ Tesorería)
        $refOwner = User::updateOrCreate(['email' => 'toni@reformasserra.test'], ['name' => 'Toni Serra', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $reformas = Tenant::updateOrCreate(
            ['slug' => 'reformas-serra-mallorca'],
            [
                'name' => 'Reformas Serra Mallorca',
                'nif' => 'B16530333',
                'email' => 'toni@reformasserra.test',
                'phone' => '971 502 180',
                'brand_color' => '#967149',
                'hero_title' => 'Cocinas a medida, reformas integrales y suelos especiales en Mallorca',
                'hero_subtitle' => 'Especialistas en porcelánico, microcemento continuo y reformas llave en mano en toda la isla. Estima tu presupuesto orientativo y solicita visita técnica sin compromiso.',
                'hero_image_path' => DemoImages::install('reformas'),
                'address' => 'Polígono Son Castelló · Gremi de Sabaters, 18 · Palma',
                'opening_hours' => 'Lun–Vie · 08:30 – 18:30 · Visitas técnicas con cita previa',
                'whatsapp_phone' => '681 220 180',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_reformas_serra',
                'subscription_status' => 'active',
            ]
        );
        $reformas->ensureCalendarToken();
        $reformas->users()->syncWithoutDetaching([$refOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $reformas->getKey(), 'module_id' => $reformasModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(4)]);
        TenantModule::updateOrCreate(['tenant_id' => $reformas->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(4)]);

        TenantContext::runFor($reformas, function () use ($reformas): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_reformas_001'], ['tenant_id' => $reformas->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(4), 'pdf_url' => url('/storage/contracts/ys_demo_reformas_001.pdf')]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_REFORMAS, 'name' => 'Reforma Integral de Cocina'], ['unit_type' => ServicePackage::UNIT_M2, 'base_price' => 680.00, 'description' => 'Demolición, fontanería, electricidad, alicatado y mobiliario a medida.', 'is_active' => true]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_REFORMAS, 'name' => 'Pavimento Continuo Microcemento'], ['unit_type' => ServicePackage::UNIT_M2, 'base_price' => 95.00, 'description' => 'Preparación de soporte, malla, 4 capas y sellado mate antideslizante.', 'is_active' => true]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_REFORMAS, 'name' => 'Reforma Completa de Baño'], ['unit_type' => ServicePackage::UNIT_PROYECTO, 'base_price' => 4800.00, 'description' => 'Plato de ducha de obra, grifería empotrada y saneamiento completo.', 'is_active' => true]);

            PortfolioProject::firstOrCreate(['module_key' => Module::KEY_REFORMAS, 'title' => 'Cocina Abierta y Microcemento en Santa Catalina'], ['location' => 'Palma · Santa Catalina', 'summary' => 'Reforma completa de vivienda de 85 m² conservando vigas de madera originales y pavimento continuo piedra.', 'completion_days' => 28, 'is_featured' => true]);
            PortfolioProject::firstOrCreate(['module_key' => Module::KEY_REFORMAS, 'title' => 'Baño Suite Piedra de Binissalem'], ['location' => 'Calvià · Portals Nous', 'summary' => 'Renovación integral de dos baños con ducha a ras de suelo y carpintería en roble natural.', 'completion_days' => 14, 'is_featured' => true]);

            $cust = Customer::firstOrCreate(['phone' => '681 220 901'], ['name' => 'Miquel Obrador', 'email' => 'miquel.obrador@ejemplo.es']);
            QuoteRequest::firstOrCreate(['quote_code' => 'PDRF-PLM001'], ['module_key' => Module::KEY_REFORMAS, 'customer_id' => $cust->getKey(), 'service_type' => 'Pavimento Continuo Microcemento', 'estimated_area_or_hours' => 65, 'location_zone' => 'Palma · Son Espanyolet', 'estimated_budget' => 6175.00, 'status' => QuoteRequest::STATUS_QUOTED, 'details' => 'Salón, pasillo y cocina en planta baja.']);

            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 601], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Certificación obra cocina Santa Catalina', 'amount' => 8500.00, 'movement_date' => now()->startOfMonth()->addDays(4)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 602], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Proveedores', 'concept' => 'Materiales porcelánico y morteros', 'amount' => 2640.00, 'movement_date' => now()->startOfMonth()->addDays(5)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
        });

        // 11. Demo Limpieza: Brisa Limpieza Balear (+ Tesorería)
        $limpOwner = User::updateOrCreate(['email' => 'laura@brisalimpieza.test'], ['name' => 'Laura Fiol', 'password' => $hashedDemoPassword, 'is_superadmin' => false]);
        $limpieza = Tenant::updateOrCreate(
            ['slug' => 'brisa-limpieza-balear'],
            [
                'name' => 'Brisa Limpieza Balear',
                'nif' => 'B16530444',
                'email' => 'laura@brisalimpieza.test',
                'phone' => '971 390 770',
                'brand_color' => '#0284C7',
                'hero_title' => 'Limpieza profesional de viviendas, fin de obra y pisos turísticos en Mallorca',
                'hero_subtitle' => 'Calcula tu presupuesto orientativo al momento según servicio, horas o vivienda y solicita fecha con confirmación directa por WhatsApp.',
                'hero_image_path' => DemoImages::install('limpieza'),
                'address' => 'Carrer de Blanquerna, 56 · Palma de Mallorca',
                'opening_hours' => 'Lun–Sáb · 08:30 – 19:30',
                'whatsapp_phone' => '690 310 770',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_brisa_limpieza',
                'subscription_status' => 'active',
            ]
        );
        $limpieza->ensureCalendarToken();
        $limpieza->users()->syncWithoutDetaching([$limpOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $limpieza->getKey(), 'module_id' => $limpiezaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(3)]);
        TenantModule::updateOrCreate(['tenant_id' => $limpieza->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(3)]);

        TenantContext::runFor($limpieza, function () use ($limpieza): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_limpieza_001'], ['tenant_id' => $limpieza->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(3), 'pdf_url' => url('/storage/contracts/ys_demo_limpieza_001.pdf')]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_LIMPIEZA, 'name' => 'Limpieza de Hogar por Horas'], ['unit_type' => ServicePackage::UNIT_HORA, 'base_price' => 22.00, 'description' => 'Personal asegurado y productos ecológicos incluidos (mín. 3 horas).', 'is_active' => true]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_LIMPIEZA, 'name' => 'Limpieza Fin de Obra'], ['unit_type' => ServicePackage::UNIT_VIVIENDA, 'base_price' => 290.00, 'description' => 'Retirada de polvo fino, cristales, carriles y desinfección completa.', 'is_active' => true]);
            ServicePackage::firstOrCreate(['module_key' => Module::KEY_LIMPIEZA, 'name' => 'Check-out Alquiler Turístico'], ['unit_type' => ServicePackage::UNIT_VIVIENDA, 'base_price' => 115.00, 'description' => 'Puesta a punto entre huéspedes, cambio de lencería y revisión de inventario.', 'is_active' => true]);

            PortfolioProject::firstOrCreate(['module_key' => Module::KEY_LIMPIEZA, 'title' => 'Puesta a Punto Fin de Obra Villa 220 m²'], ['location' => 'Sóller · Puerto de Sóller', 'summary' => 'Equipo de 3 operarias en jornada intensiva con maquinaria de aspiración industrial y cristales.', 'completion_days' => 1, 'is_featured' => true]);
            PortfolioProject::firstOrCreate(['module_key' => Module::KEY_LIMPIEZA, 'title' => 'Check-out y Puesta a Punto Apartamento Turístico'], ['location' => 'Palma · El Molinar', 'summary' => 'Limpieza completa de 3 dormitorios, dos baños, terraza y reposición de lencería entre estancias.', 'completion_days' => 1, 'is_featured' => true]);

            $cust = Customer::firstOrCreate(['phone' => '690 310 550'], ['name' => 'Isabel Morey', 'email' => 'isabel.morey@ejemplo.es']);
            QuoteRequest::firstOrCreate(['quote_code' => 'PDLM-SLR001'], ['module_key' => Module::KEY_LIMPIEZA, 'customer_id' => $cust->getKey(), 'service_type' => 'Check-out Alquiler Turístico', 'estimated_area_or_hours' => 1, 'location_zone' => 'Deià / Sóller', 'estimated_budget' => 115.00, 'status' => QuoteRequest::STATUS_NEW, 'details' => 'Vivienda vacacional de 3 dormitorios, entrada cada sábado.']);

            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 701], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Servicios semanales villas turísticas', 'amount' => 1680.00, 'movement_date' => now()->startOfMonth()->addDays(2)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_TRANSFER]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 702], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Suministros', 'concept' => 'Productos ecológicos y lavandería', 'amount' => 215.40, 'movement_date' => now()->startOfMonth()->addDays(4)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CARD]);
        });

        // 12. Tenant Demo Barbería (is_demo = true) para completar los 8 sectores del catálogo /ventas
        $demoBarberOwner = User::updateOrCreate(
            ['email' => 'demo.barberia@prodigitalmallorca.com'],
            ['name' => 'Biel Demo Barbería', 'password' => $hashedDemoPassword, 'is_superadmin' => false, 'is_sales' => false]
        );
        $demoBarberia = Tenant::updateOrCreate(
            ['slug' => 'barberia-demo-palma'],
            [
                'name' => 'Barbería Demo Palma',
                'nif' => 'B16530999',
                'email' => 'demo.barberia@prodigitalmallorca.com',
                'phone' => '971 200 990',
                'brand_color' => '#1B4332',
                'hero_image_path' => DemoImages::install('barberia'),
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_barberia_palma',
                'subscription_status' => 'active',
            ]
        );
        $demoBarberia->ensureCalendarToken();
        $demoBarberia->users()->syncWithoutDetaching([$demoBarberOwner->getKey() => ['role' => 'owner']]);
        TenantModule::updateOrCreate(['tenant_id' => $demoBarberia->getKey(), 'module_id' => $barberiaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(15)]);
        TenantModule::updateOrCreate(['tenant_id' => $demoBarberia->getKey(), 'module_id' => $tesoreriaModule->getKey()], ['status' => TenantModule::STATUS_ACTIVE, 'activated_at' => now()->subDays(15)]);

        TenantContext::runFor($demoBarberia, function () use ($demoBarberia, $nextWorkday): void {
            Contract::updateOrCreate(['external_id' => 'ys_demo_barberia_palma_001'], ['tenant_id' => $demoBarberia->getKey(), 'provider' => 'yousign', 'status' => Contract::STATUS_SIGNED, 'signed_at' => now()->subDays(15), 'pdf_url' => url('/storage/contracts/ys_demo_barberia_palma_001.pdf')]);
            $b1 = Barber::firstOrCreate(['name' => 'Guillem Cortés'], ['specialty' => 'Corte clásico y perfilado a navaja', 'is_active' => true]);
            Barber::firstOrCreate(['name' => 'Adrià Fluxà'], ['specialty' => 'Degradados y estilismo', 'is_active' => true]);
            $s1 = BarberService::firstOrCreate(['name' => 'Corte Clásico'], ['duration_minutes' => 30, 'price' => 22.00, 'is_active' => true]);
            BarberService::firstOrCreate(['name' => 'Corte y Barba Completo'], ['duration_minutes' => 45, 'price' => 32.00, 'is_active' => true]);
            BarberService::firstOrCreate(['name' => 'Afeitado Tradicional'], ['duration_minutes' => 30, 'price' => 20.00, 'is_active' => true]);
            $cust = Customer::firstOrCreate(['phone' => '619 880 100'], ['name' => 'Antoni Mir', 'email' => 'antoni.mir@ejemplo.es']);
            Appointment::firstOrCreate(['booking_code' => 'PD-DMO001'], ['barber_id' => $b1->getKey(), 'date' => $nextWorkday->format('Y-m-d'), 'start_time' => '10:00:00', 'service_id' => $s1->getKey(), 'customer_id' => $cust->getKey(), 'end_time' => '10:30:00', 'status' => Appointment::STATUS_CONFIRMED]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 801], ['type' => CashflowMovement::TYPE_INCOME, 'category' => 'Servicios', 'concept' => 'Caja semanal cortes y barbas', 'amount' => 1540.00, 'movement_date' => now()->startOfMonth()->addDays(3)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_CARD]);
            CashflowMovement::firstOrCreate(['source_type' => 'seed_demo', 'source_id' => 802], ['type' => CashflowMovement::TYPE_EXPENSE, 'category' => 'Alquiler', 'concept' => 'Alquiler local Avenidas Palma', 'amount' => 950.00, 'movement_date' => now()->startOfMonth()->addDays(1)->format('Y-m-d'), 'payment_method' => CashflowMovement::METHOD_SEPA]);
        });
    }

    private function nextBusinessDay(Carbon $date): Carbon
    {
        $cursor = $date->copy()->startOfDay();
        if ($cursor->isToday()) {
            $cursor->addDay();
        }
        while ($cursor->isSunday()) {
            $cursor->addDay();
        }

        return $cursor;
    }
}
