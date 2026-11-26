<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Module;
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

        // 2. Catálogo de módulos
        $barberiaModule = Module::updateOrCreate(
            ['key' => Module::KEY_BARBERIA],
            [
                'name' => 'Módulo Barbería y Reservas',
                'monthly_price' => 49.00,
                'is_active' => true,
            ]
        );

        Module::updateOrCreate(
            ['key' => 'estetica'],
            [
                'name' => 'Módulo Estética y Cabina (Próximamente)',
                'monthly_price' => 59.00,
                'is_active' => false,
            ]
        );

        $nextWorkday = $this->nextBusinessDay(now());
        $secondWorkday = $this->nextBusinessDay($nextWorkday->copy()->addDay());

        // 3. Barbería de prueba 1: Barbería Tramuntana (Palma Centro)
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
                'stripe_customer_id' => 'cus_demo_tramuntana',
                'subscription_status' => 'active',
            ]
        );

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

        // 4. Barbería de prueba 2: Salón Santa Catalina (Palma - Santa Catalina)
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
                'stripe_customer_id' => 'cus_demo_santacatalina',
                'subscription_status' => 'active',
            ]
        );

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
