<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Contract;
use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\NailSpecialist;
use App\Models\RestaurantCategory;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\RestaurantTable;
use App\Models\SportsCourt;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. SuperAdmin ProDigital
        User::updateOrCreate(
            ['email' => 'admin@prodigitalmallorca.com'],
            [
                'name' => 'Administrador ProDigital',
                'password' => Hash::make('ProDigital2026!'),
                'is_superadmin' => true,
            ]
        );

        // 2. Catálogo de módulos (Fase 1 + Fase 2 Oleada 1)
        $barberiaModule = Module::updateOrCreate(
            ['key' => Module::KEY_BARBERIA],
            [
                'name' => 'Módulo Barbería y Reservas',
                'monthly_price' => 49.00,
                'is_active' => true,
            ]
        );

        $nailsModule = Module::updateOrCreate(
            ['key' => Module::KEY_NAILS],
            [
                'name' => 'Módulo Uñas y Estética',
                'monthly_price' => 49.00,
                'is_active' => true,
            ]
        );

        $pistasModule = Module::updateOrCreate(
            ['key' => Module::KEY_PISTAS],
            [
                'name' => 'Módulo Pistas Deportivas',
                'monthly_price' => 69.00,
                'is_active' => true,
            ]
        );

        $restauranteModule = Module::updateOrCreate(
            ['key' => Module::KEY_RESTAURANTE],
            [
                'name' => 'Módulo Restaurante y Carta QR',
                'monthly_price' => 59.00,
                'is_active' => true,
            ]
        );

        $nextWorkday = $this->nextBusinessDay(now());
        $secondWorkday = $this->nextBusinessDay($nextWorkday->copy()->addDay());

        // 3. Fase 1 — Barbería de prueba 1: Barbería Tramuntana (Palma Centro)
        $tramuntanaOwner = User::updateOrCreate(
            ['email' => 'marc@tramuntana.test'],
            [
                'name' => 'Marc Soler',
                'password' => Hash::make('Barberia2026!'),
                'is_superadmin' => false,
            ]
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

        $tramuntana->users()->syncWithoutDetaching([
            $tramuntanaOwner->getKey() => ['role' => 'owner'],
        ]);

        TenantModule::updateOrCreate(
            [
                'tenant_id' => $tramuntana->getKey(),
                'module_id' => $barberiaModule->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now()->subDays(20),
            ]
        );

        TenantContext::runFor($tramuntana, function () use ($tramuntana, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_tramuntana_001'],
                [
                    'tenant_id' => $tramuntana->getKey(),
                    'provider' => 'yousign',
                    'status' => Contract::STATUS_SIGNED,
                    'signed_at' => now()->subDays(20),
                    'pdf_url' => url('/storage/contracts/ys_demo_tramuntana_001.pdf'),
                ]
            );

            $marc = Barber::firstOrCreate(
                ['name' => 'Marc Soler'],
                ['specialty' => 'Corte clásico a tijera y navaja', 'is_active' => true]
            );
            $joan = Barber::firstOrCreate(
                ['name' => 'Joan Ripoll'],
                ['specialty' => 'Degradados y arreglo de barba', 'is_active' => true]
            );

            $corteClasico = BarberService::firstOrCreate(
                ['name' => 'Corte Clásico'],
                ['duration_minutes' => 30, 'price' => 22.00, 'is_active' => true]
            );
            $corteBarba = BarberService::firstOrCreate(
                ['name' => 'Corte y Arreglo de Barba'],
                ['duration_minutes' => 45, 'price' => 32.00, 'is_active' => true]
            );
            BarberService::firstOrCreate(
                ['name' => 'Afeitado Tradicional a Navaja'],
                ['duration_minutes' => 30, 'price' => 20.00, 'is_active' => true]
            );
            BarberService::firstOrCreate(
                ['name' => 'Perfilado de Barba'],
                ['duration_minutes' => 20, 'price' => 15.00, 'is_active' => true]
            );

            $c1 = Customer::firstOrCreate(
                ['phone' => '611 200 301'],
                ['name' => 'Jaume Oliver', 'email' => 'jaume.oliver@ejemplo.es', 'notes' => 'Prefiere degradado medio.']
            );
            $c2 = Customer::firstOrCreate(
                ['phone' => '611 200 302'],
                ['name' => 'Biel Rosselló', 'email' => 'biel.rossello@ejemplo.es', 'notes' => 'Barba perfilada a navaja.']
            );
            $c3 = Customer::firstOrCreate(
                ['phone' => '611 200 303'],
                ['name' => 'Mateu Vallespir', 'email' => null, 'notes' => 'Cliente habitual de mañanas.']
            );

            Appointment::firstOrCreate(
                [
                    'barber_id' => $marc->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'start_time' => '10:00:00',
                ],
                [
                    'service_id' => $corteClasico->getKey(),
                    'customer_id' => $c1->getKey(),
                    'end_time' => '10:30:00',
                    'status' => Appointment::STATUS_CONFIRMED,
                    'booking_code' => 'PD-TRM001',
                ]
            );

            Appointment::firstOrCreate(
                [
                    'barber_id' => $joan->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'start_time' => '11:00:00',
                ],
                [
                    'service_id' => $corteBarba->getKey(),
                    'customer_id' => $c2->getKey(),
                    'end_time' => '11:45:00',
                    'status' => Appointment::STATUS_CONFIRMED,
                    'booking_code' => 'PD-TRM002',
                ]
            );

            Appointment::firstOrCreate(
                [
                    'barber_id' => $marc->getKey(),
                    'date' => $secondWorkday->format('Y-m-d'),
                    'start_time' => '16:30:00',
                ],
                [
                    'service_id' => $corteClasico->getKey(),
                    'customer_id' => $c3->getKey(),
                    'end_time' => '17:00:00',
                    'status' => Appointment::STATUS_CONFIRMED,
                    'booking_code' => 'PD-TRM003',
                ]
            );
        });

        // 4. Fase 1 — Barbería de prueba 2: Salón Santa Catalina (Palma - Santa Catalina)
        $catalinaOwner = User::updateOrCreate(
            ['email' => 'pau@santacatalina.test'],
            [
                'name' => 'Pau Nadal',
                'password' => Hash::make('Barberia2026!'),
                'is_superadmin' => false,
            ]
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

        $catalina->users()->syncWithoutDetaching([
            $catalinaOwner->getKey() => ['role' => 'owner'],
        ]);

        TenantModule::updateOrCreate(
            [
                'tenant_id' => $catalina->getKey(),
                'module_id' => $barberiaModule->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now()->subDays(12),
            ]
        );

        TenantContext::runFor($catalina, function () use ($catalina, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_catalina_001'],
                [
                    'tenant_id' => $catalina->getKey(),
                    'provider' => 'yousign',
                    'status' => Contract::STATUS_SIGNED,
                    'signed_at' => now()->subDays(12),
                    'pdf_url' => url('/storage/contracts/ys_demo_catalina_001.pdf'),
                ]
            );

            $pau = Barber::firstOrCreate(
                ['name' => 'Pau Nadal'],
                ['specialty' => 'Estilismo masculino y tijera', 'is_active' => true]
            );
            $tomeu = Barber::firstOrCreate(
                ['name' => 'Tomeu Ferrer'],
                ['specialty' => 'Skin fade y diseño de barba', 'is_active' => true]
            );

            $corteEditorial = BarberService::firstOrCreate(
                ['name' => 'Corte Editorial'],
                ['duration_minutes' => 35, 'price' => 25.00, 'is_active' => true]
            );
            $ritualBarba = BarberService::firstOrCreate(
                ['name' => 'Ritual Barba con Toalla Caliente'],
                ['duration_minutes' => 30, 'price' => 19.00, 'is_active' => true]
            );
            BarberService::firstOrCreate(
                ['name' => 'Pack Corte y Ritual Completo'],
                ['duration_minutes' => 60, 'price' => 40.00, 'is_active' => true]
            );

            $sc1 = Customer::firstOrCreate(
                ['phone' => '622 400 810'],
                ['name' => 'Andreu Gelabert', 'email' => 'andreu.gelabert@ejemplo.es', 'notes' => 'Corte textura superior.']
            );
            $sc2 = Customer::firstOrCreate(
                ['phone' => '622 400 811'],
                ['name' => 'Lluc Canyelles', 'email' => 'lluc.canyelles@ejemplo.es', 'notes' => 'Alergia a loción mentolada.']
            );

            Appointment::firstOrCreate(
                [
                    'barber_id' => $pau->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'start_time' => '10:30:00',
                ],
                [
                    'service_id' => $corteEditorial->getKey(),
                    'customer_id' => $sc1->getKey(),
                    'end_time' => '11:05:00',
                    'status' => Appointment::STATUS_CONFIRMED,
                    'booking_code' => 'PD-CAT001',
                ]
            );

            Appointment::firstOrCreate(
                [
                    'barber_id' => $tomeu->getKey(),
                    'date' => $secondWorkday->format('Y-m-d'),
                    'start_time' => '17:00:00',
                ],
                [
                    'service_id' => $ritualBarba->getKey(),
                    'customer_id' => $sc2->getKey(),
                    'end_time' => '17:30:00',
                    'status' => Appointment::STATUS_CONFIRMED,
                    'booking_code' => 'PD-CAT002',
                ]
            );
        });

        // 5. Oleada 1 — Tenant Demo Nails: Atelier Uñas Palma (Palma Centro)
        $nailsOwner = User::updateOrCreate(
            ['email' => 'clara@atelierunas.test'],
            [
                'name' => 'Clara Muntaner',
                'password' => Hash::make('Demo2026!'),
                'is_superadmin' => false,
            ]
        );

        $atelierNails = Tenant::updateOrCreate(
            ['slug' => 'atelier-unas-palma'],
            [
                'name' => 'Atelier Uñas Palma',
                'nif' => 'B16520111',
                'email' => 'clara@atelierunas.test',
                'phone' => '971 712 340',
                'brand_color' => '#7C2D12',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_atelier_unas',
                'subscription_status' => 'active',
            ]
        );
        $atelierNails->ensureCalendarToken();

        $atelierNails->users()->syncWithoutDetaching([
            $nailsOwner->getKey() => ['role' => 'owner'],
        ]);

        TenantModule::updateOrCreate(
            [
                'tenant_id' => $atelierNails->getKey(),
                'module_id' => $nailsModule->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now()->subDays(10),
            ]
        );

        TenantContext::runFor($atelierNails, function () use ($atelierNails, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_nails_001'],
                [
                    'tenant_id' => $atelierNails->getKey(),
                    'provider' => 'yousign',
                    'status' => Contract::STATUS_SIGNED,
                    'signed_at' => now()->subDays(10),
                    'pdf_url' => url('/storage/contracts/ys_demo_nails_001.pdf'),
                ]
            );

            $clara = NailSpecialist::firstOrCreate(
                ['name' => 'Clara Muntaner'],
                ['specialty' => 'Manicura rusa y refuerzo BIAB', 'is_active' => true]
            );
            $sofia = NailSpecialist::firstOrCreate(
                ['name' => 'Sofía Riera'],
                ['specialty' => 'Acrílico estructural y Nail Art minimalista', 'is_active' => true]
            );

            $manicura = NailService::firstOrCreate(
                ['name' => 'Manicura Rusa Semipermanente'],
                ['category' => NailService::CATEGORY_MANICURA, 'duration_minutes' => 60, 'price' => 34.00, 'is_active' => true]
            );
            $pedicura = NailService::firstOrCreate(
                ['name' => 'Pedicura Spa Completa'],
                ['category' => NailService::CATEGORY_PEDICURA, 'duration_minutes' => 60, 'price' => 42.00, 'is_active' => true]
            );
            NailService::firstOrCreate(
                ['name' => 'Extensión Acrílico Natural'],
                ['category' => NailService::CATEGORY_ACRILICO, 'duration_minutes' => 90, 'price' => 58.00, 'is_active' => true]
            );
            NailService::firstOrCreate(
                ['name' => 'Diseño Nail Art Editorial'],
                ['category' => NailService::CATEGORY_NAIL_ART, 'duration_minutes' => 30, 'price' => 18.00, 'is_active' => true]
            );

            $nc1 = Customer::firstOrCreate(
                ['phone' => '633 110 401'],
                ['name' => 'Marta Bonet', 'email' => 'marta.bonet@ejemplo.es', 'notes' => 'Alergia a acetona pura.']
            );
            $nc2 = Customer::firstOrCreate(
                ['phone' => '633 110 402'],
                ['name' => 'Aina Mascaró', 'email' => 'aina.mascaro@ejemplo.es', 'notes' => 'Prefiere tonos neutros.']
            );

            NailAppointment::firstOrCreate(
                [
                    'specialist_id' => $clara->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'start_time' => '10:00:00',
                ],
                [
                    'service_id' => $manicura->getKey(),
                    'customer_id' => $nc1->getKey(),
                    'end_time' => '11:00:00',
                    'status' => NailAppointment::STATUS_CONFIRMED,
                    'notes' => 'Nota interna sensible: piel muy reactiva',
                    'booking_code' => 'PDN-PLM001',
                ]
            );

            NailAppointment::firstOrCreate(
                [
                    'specialist_id' => $sofia->getKey(),
                    'date' => $secondWorkday->format('Y-m-d'),
                    'start_time' => '16:00:00',
                ],
                [
                    'service_id' => $pedicura->getKey(),
                    'customer_id' => $nc2->getKey(),
                    'end_time' => '17:00:00',
                    'status' => NailAppointment::STATUS_CONFIRMED,
                    'booking_code' => 'PDN-PLM002',
                ]
            );
        });

        // 6. Oleada 1 — Tenant Demo Pistas: Club Pistas Marratxí (Marratxí)
        $pistasOwner = User::updateOrCreate(
            ['email' => 'xisco@pistasmarratxi.test'],
            [
                'name' => 'Xisco Coll',
                'password' => Hash::make('Demo2026!'),
                'is_superadmin' => false,
            ]
        );

        $clubPistas = Tenant::updateOrCreate(
            ['slug' => 'club-pistas-marratxi'],
            [
                'name' => 'Club Pistas Marratxí',
                'nif' => 'B16520222',
                'email' => 'xisco@pistasmarratxi.test',
                'phone' => '971 604 880',
                'brand_color' => '#0F3D3E',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_pistas_marratxi',
                'subscription_status' => 'active',
            ]
        );
        $clubPistas->ensureCalendarToken();

        $clubPistas->users()->syncWithoutDetaching([
            $pistasOwner->getKey() => ['role' => 'owner'],
        ]);

        TenantModule::updateOrCreate(
            [
                'tenant_id' => $clubPistas->getKey(),
                'module_id' => $pistasModule->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now()->subDays(9),
            ]
        );

        TenantContext::runFor($clubPistas, function () use ($clubPistas, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_pistas_001'],
                [
                    'tenant_id' => $clubPistas->getKey(),
                    'provider' => 'yousign',
                    'status' => Contract::STATUS_SIGNED,
                    'signed_at' => now()->subDays(9),
                    'pdf_url' => url('/storage/contracts/ys_demo_pistas_001.pdf'),
                ]
            );

            $padel1 = SportsCourt::firstOrCreate(
                ['name' => 'Pista Pádel 1 Panorámica'],
                ['sport_type' => SportsCourt::SPORT_PADEL, 'surface' => 'Césped azul WPT', 'hourly_rate' => 24.00, 'is_covered' => true, 'is_active' => true]
            );
            SportsCourt::firstOrCreate(
                ['name' => 'Pista Pádel 2 Exterior'],
                ['sport_type' => SportsCourt::SPORT_PADEL, 'surface' => 'Césped fibrilado', 'hourly_rate' => 20.00, 'is_covered' => false, 'is_active' => true]
            );
            $futbol7 = SportsCourt::firstOrCreate(
                ['name' => 'Campo Fútbol 7 Norte'],
                ['sport_type' => SportsCourt::SPORT_FUTBOL_7, 'surface' => 'Césped FIFA Pro', 'hourly_rate' => 65.00, 'is_covered' => false, 'is_active' => true]
            );
            SportsCourt::firstOrCreate(
                ['name' => 'Pista Fútbol 5 Indoor'],
                ['sport_type' => SportsCourt::SPORT_FUTBOL_5, 'surface' => 'Césped sintético', 'hourly_rate' => 48.00, 'is_covered' => true, 'is_active' => true]
            );

            $pc1 = Customer::firstOrCreate(
                ['phone' => '644 300 710'],
                ['name' => 'David Ramis', 'email' => 'david.ramis@ejemplo.es', 'notes' => 'Liga semanal de pádel.']
            );
            $pc2 = Customer::firstOrCreate(
                ['phone' => '644 300 711'],
                ['name' => 'Sergi Llabrés', 'email' => 'sergi.llabres@ejemplo.es', 'notes' => 'Capitán equipo jueves.']
            );

            CourtBooking::firstOrCreate(
                [
                    'court_id' => $padel1->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'start_time' => '18:00:00',
                ],
                [
                    'customer_id' => $pc1->getKey(),
                    'end_time' => '19:00:00',
                    'total_price' => 24.00,
                    'status' => CourtBooking::STATUS_CONFIRMED,
                    'booking_code' => 'PDP-MRX001',
                ]
            );

            CourtBooking::firstOrCreate(
                [
                    'court_id' => $futbol7->getKey(),
                    'date' => $secondWorkday->format('Y-m-d'),
                    'start_time' => '20:00:00',
                ],
                [
                    'customer_id' => $pc2->getKey(),
                    'end_time' => '21:00:00',
                    'total_price' => 65.00,
                    'status' => CourtBooking::STATUS_CONFIRMED,
                    'booking_code' => 'PDP-MRX002',
                ]
            );
        });

        // 7. Oleada 1 — Tenant Demo Restaurante: Bistró Santa Catalina (Palma - Santa Catalina)
        $restauranteOwner = User::updateOrCreate(
            ['email' => 'maria@bistrosantacatalina.test'],
            [
                'name' => 'Maria Alcover',
                'password' => Hash::make('Demo2026!'),
                'is_superadmin' => false,
            ]
        );

        $bistro = Tenant::updateOrCreate(
            ['slug' => 'bistro-santa-catalina'],
            [
                'name' => 'Bistró Santa Catalina',
                'nif' => 'B16520333',
                'email' => 'maria@bistrosantacatalina.test',
                'phone' => '971 289 510',
                'brand_color' => '#292524',
                'status' => Tenant::STATUS_ACTIVE,
                'is_demo' => true,
                'stripe_customer_id' => 'cus_demo_bistro_catalina',
                'subscription_status' => 'active',
            ]
        );
        $bistro->ensureCalendarToken();

        $bistro->users()->syncWithoutDetaching([
            $restauranteOwner->getKey() => ['role' => 'owner'],
        ]);

        TenantModule::updateOrCreate(
            [
                'tenant_id' => $bistro->getKey(),
                'module_id' => $restauranteModule->getKey(),
            ],
            [
                'status' => TenantModule::STATUS_ACTIVE,
                'activated_at' => now()->subDays(7),
            ]
        );

        TenantContext::runFor($bistro, function () use ($bistro, $nextWorkday, $secondWorkday): void {
            Contract::updateOrCreate(
                ['external_id' => 'ys_demo_restaurante_001'],
                [
                    'tenant_id' => $bistro->getKey(),
                    'provider' => 'yousign',
                    'status' => Contract::STATUS_SIGNED,
                    'signed_at' => now()->subDays(7),
                    'pdf_url' => url('/storage/contracts/ys_demo_restaurante_001.pdf'),
                ]
            );

            $entrantes = RestaurantCategory::firstOrCreate(
                ['name' => 'Entrantes de Mercado'],
                ['sort_order' => 1, 'is_active' => true]
            );
            $principales = RestaurantCategory::firstOrCreate(
                ['name' => 'Arroces y Principales'],
                ['sort_order' => 2, 'is_active' => true]
            );
            $postres = RestaurantCategory::firstOrCreate(
                ['name' => 'Postres de la Casa'],
                ['sort_order' => 3, 'is_active' => true]
            );

            RestaurantDish::firstOrCreate(
                ['name' => 'Coca de Trampó Mallorquín'],
                [
                    'category_id' => $entrantes->getKey(),
                    'description' => 'Masa artesanal de aceite de oliva con pimiento rojo, tomate de ramallet y cebolla.',
                    'price' => 11.50,
                    'allergens' => ['gluten'],
                    'is_vegetarian' => true,
                    'is_gluten_free' => false,
                    'is_available' => true,
                ]
            );
            RestaurantDish::firstOrCreate(
                ['name' => 'Tartar de Tomate Ramallet y Aguacate'],
                [
                    'category_id' => $entrantes->getKey(),
                    'description' => 'Con alcaparras de Campos, aceite de oliva virgen extra y flor de sal d\'Es Trenc.',
                    'price' => 13.00,
                    'allergens' => [],
                    'is_vegetarian' => true,
                    'is_gluten_free' => true,
                    'is_available' => true,
                ]
            );
            RestaurantDish::firstOrCreate(
                ['name' => 'Arroz Seco de Gamba Roja de Sóller'],
                [
                    'category_id' => $principales->getKey(),
                    'description' => 'Elaborado con fumet de pescado de roca y alioli suave.',
                    'price' => 26.50,
                    'allergens' => ['crustaceos', 'pescado', 'huevo'],
                    'is_vegetarian' => false,
                    'is_gluten_free' => true,
                    'is_available' => true,
                ]
            );
            RestaurantDish::firstOrCreate(
                ['name' => 'Lubina Salvaje a la Brasa'],
                [
                    'category_id' => $principales->getKey(),
                    'description' => 'Acompañada de verduras de temporada asadas al carbón.',
                    'price' => 24.00,
                    'allergens' => ['pescado'],
                    'is_vegetarian' => false,
                    'is_gluten_free' => true,
                    'is_available' => true,
                ]
            );
            RestaurantDish::firstOrCreate(
                ['name' => 'Gató de Almendra Mallorquina'],
                [
                    'category_id' => $postres->getKey(),
                    'description' => 'Bizcocho tradicional sin harina de trigo servido con helado artesano de almendra.',
                    'price' => 7.50,
                    'allergens' => ['frutos_secos', 'huevo', 'lacteos'],
                    'is_vegetarian' => true,
                    'is_gluten_free' => true,
                    'is_available' => true,
                ]
            );

            $mesaTerraza = RestaurantTable::firstOrCreate(
                ['name' => 'Terraza 01'],
                ['capacity' => 4, 'zone' => RestaurantTable::ZONE_TERRAZA, 'is_active' => true]
            );
            RestaurantTable::firstOrCreate(
                ['name' => 'Terraza 02'],
                ['capacity' => 2, 'zone' => RestaurantTable::ZONE_TERRAZA, 'is_active' => true]
            );
            $mesaInterior = RestaurantTable::firstOrCreate(
                ['name' => 'Sala 01'],
                ['capacity' => 6, 'zone' => RestaurantTable::ZONE_INTERIOR, 'is_active' => true]
            );
            RestaurantTable::firstOrCreate(
                ['name' => 'Sala 02'],
                ['capacity' => 4, 'zone' => RestaurantTable::ZONE_INTERIOR, 'is_active' => true]
            );

            $rc1 = Customer::firstOrCreate(
                ['phone' => '655 820 190'],
                ['name' => 'Elena Vidal', 'email' => 'elena.vidal@ejemplo.es', 'notes' => 'Celíaca en la mesa.']
            );
            $rc2 = Customer::firstOrCreate(
                ['phone' => '655 820 191'],
                ['name' => 'Jordi Seguí', 'email' => 'jordi.segui@ejemplo.es', 'notes' => 'Aniversario.']
            );

            RestaurantReservation::firstOrCreate(
                [
                    'table_id' => $mesaTerraza->getKey(),
                    'date' => $nextWorkday->format('Y-m-d'),
                    'time_slot' => '20:30:00',
                ],
                [
                    'customer_id' => $rc1->getKey(),
                    'party_size' => 4,
                    'zone_preference' => RestaurantReservation::ZONE_TERRAZA,
                    'status' => RestaurantReservation::STATUS_CONFIRMED,
                    'notes' => 'Nota sensible: intolerancia severa al gluten',
                    'booking_code' => 'PDR-CAT001',
                ]
            );

            RestaurantReservation::firstOrCreate(
                [
                    'table_id' => $mesaInterior->getKey(),
                    'date' => $secondWorkday->format('Y-m-d'),
                    'time_slot' => '14:00:00',
                ],
                [
                    'customer_id' => $rc2->getKey(),
                    'party_size' => 5,
                    'zone_preference' => RestaurantReservation::ZONE_INTERIOR,
                    'status' => RestaurantReservation::STATUS_CONFIRMED,
                    'booking_code' => 'PDR-CAT002',
                ]
            );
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
