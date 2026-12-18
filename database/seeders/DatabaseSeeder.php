<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Catálogo base de módulos necesario en producción y resto de entornos
        $modules = [
            [Module::KEY_BARBERIA, 'Módulo Barbería y Reservas'],
            [Module::KEY_NAILS, 'Módulo Uñas y Estética'],
            [Module::KEY_PISTAS, 'Módulo Pistas Deportivas'],
            [Module::KEY_RESTAURANTE, 'Módulo Restaurante y Carta QR'],
            [Module::KEY_LATINOS, 'Módulo Tienda Productos Latinos'],
            [Module::KEY_DISTRIBUIDORA, 'Módulo Distribuidora 24h B2B'],
            [Module::KEY_REFORMAS, 'Módulo Reformas y Presupuestos'],
            [Module::KEY_LIMPIEZA, 'Módulo Servicios de Limpieza'],
            [Module::KEY_TESORERIA, 'Módulo Control de Caja y Tesorería'],
        ];

        foreach ($modules as [$key, $name]) {
            Module::updateOrCreate(
                ['key' => $key],
                ['name' => $name, 'monthly_price' => 20.00, 'is_active' => true]
            );
        }

        // 2. SuperAdmin inicial desde variables de entorno (nunca con contraseña fija en código)
        $adminEmail = trim((string) env('ADMIN_EMAIL', ''));
        $adminPassword = (string) env('ADMIN_PASSWORD', '');

        if ($adminEmail !== '' && $adminPassword !== '') {
            User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'Administrador ProDigital',
                    'password' => Hash::make($adminPassword),
                    'is_superadmin' => true,
                    'is_sales' => true,
                ]
            );
        }

        // 3. Los datos demo solo se siembran fuera de producción
        if (app()->environment(['local', 'staging', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}
