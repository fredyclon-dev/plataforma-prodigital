<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Tenant;
use App\Models\TenantModule;
use Illuminate\View\View;

class SalesCatalogController extends Controller
{
    public function index(): View
    {
        $sectorOrder = [
            Module::KEY_BARBERIA,
            Module::KEY_NAILS,
            Module::KEY_PISTAS,
            Module::KEY_RESTAURANTE,
            Module::KEY_LATINOS,
            Module::KEY_DISTRIBUIDORA,
            Module::KEY_REFORMAS,
            Module::KEY_LIMPIEZA,
        ];

        $modules = Module::whereIn('key', array_merge($sectorOrder, [Module::KEY_TESORERIA]))
            ->get()
            ->keyBy('key');

        // REGLA CRÍTICA: Nunca consultar ni listar tenants reales (is_demo = false).
        $demoTenants = Tenant::query()
            ->where('is_demo', true)
            ->where('status', Tenant::STATUS_ACTIVE)
            ->with([
                'tenantModules' => fn ($q) => $q->where('status', TenantModule::STATUS_ACTIVE)->with('module'),
            ])
            ->orderBy('name')
            ->get();

        $demoBySector = [];
        foreach ($demoTenants as $tenant) {
            foreach ($tenant->tenantModules as $tm) {
                $key = $tm->module?->key;
                if ($key && in_array($key, $sectorOrder, true) && ! isset($demoBySector[$key])) {
                    $demoBySector[$key] = $tenant;
                }
            }
        }

        $definitions = $this->sectorDefinitions();
        $spreads = [];

        foreach ($sectorOrder as $index => $key) {
            $module = $modules->get($key);
            /** @var Tenant|null $demoTenant */
            $demoTenant = $demoBySector[$key] ?? null;
            $meta = $definitions[$key];

            $publicUrl = $demoTenant ? $this->publicUrlForSector($key, $demoTenant->slug) : null;

            $spreads[] = [
                'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'key' => $key,
                'short_label' => $meta['short_label'],
                'sector_title' => $module?->name ?? $meta['fallback_title'],
                'category_tag' => $meta['category_tag'],
                'monthly_price' => $module ? (float) $module->monthly_price : $meta['fallback_price'],
                'route_pattern' => $meta['route_pattern'],
                'demo_tenant' => $demoTenant,
                'public_url' => $publicUrl,
                'register_url' => route('onboarding.create', ['module' => $key]),
                'customer_summary' => $meta['customer_summary'],
                'customer_steps' => $meta['customer_steps'],
                'wireframe_items' => $meta['wireframe_items'],
                'business_summary' => $meta['business_summary'],
                'business_benefits' => $meta['business_benefits'],
                'has_calendar_ics' => $meta['has_calendar_ics'],
            ];
        }

        $tesoreriaModule = $modules->get(Module::KEY_TESORERIA);

        return view('sales.catalog', [
            'spreads' => $spreads,
            'tesoreriaPrice' => $tesoreriaModule ? (float) $tesoreriaModule->monthly_price : 29.00,
            'user' => auth()->user(),
        ]);
    }

    protected function publicUrlForSector(string $key, string $slug): string
    {
        return match ($key) {
            Module::KEY_BARBERIA => route('public.booking.show', ['tenant' => $slug]),
            Module::KEY_NAILS => route('public.nails.show', ['tenant' => $slug]),
            Module::KEY_PISTAS => route('public.pistas.show', ['tenant' => $slug]),
            Module::KEY_RESTAURANTE => route('public.restaurante.show', ['tenant' => $slug]),
            Module::KEY_LATINOS => route('public.latinos.show', ['tenant' => $slug]),
            Module::KEY_DISTRIBUIDORA => route('public.distribuidora.show', ['tenant' => $slug]),
            Module::KEY_REFORMAS => route('public.reformas.show', ['tenant' => $slug]),
            Module::KEY_LIMPIEZA => route('public.limpieza.show', ['tenant' => $slug]),
            default => route('public.booking.show', ['tenant' => $slug]),
        };
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function sectorDefinitions(): array
    {
        return [
            Module::KEY_BARBERIA => [
                'short_label' => 'Barbería',
                'fallback_title' => 'Módulo Barbería y Reservas',
                'category_tag' => 'Agenda y Citas',
                'fallback_price' => 49.00,
                'route_pattern' => '/b/{slug}',
                'has_calendar_ics' => true,
                'customer_summary' => 'El cliente reserva corte o barba en menos de 4 toques desde el móvil, elige barbero y recibe código de confirmación con botón directo a Google Calendar.',
                'customer_steps' => [
                    'Selección de servicio con duración y precio cerrado.',
                    'Elección de barbero y consulta de franjas libres en tiempo real.',
                    'Confirmación inmediata con código y enlace a Google Calendar / .ics.',
                ],
                'wireframe_items' => ['Corte Clásico · 30 min · 22 €', 'Barbero titular · 10:00 / 10:30 / 11:00', 'Confirmación PD-XXXX + Google Calendar'],
                'business_summary' => 'Control completo de servicios, equipo de barberos, ficha de clientes y agenda con bloqueo estricto anti-doble reserva en base de datos.',
                'business_benefits' => [
                    'Índice único en MySQL que hace imposible duplicar una cita a la misma hora.',
                    'Feed privado .ics sincronizable con Google Calendar y Apple Calendar (RGPD).',
                    'Registro automático e idempotente de ingresos en Tesorería al completar citas.',
                    'Marca blanca con logotipo, color corporativo y enlace propio /b/negocio.',
                ],
            ],
            Module::KEY_NAILS => [
                'short_label' => 'Uñas y Estética',
                'fallback_title' => 'Módulo Uñas y Estética',
                'category_tag' => 'Agenda y Citas',
                'fallback_price' => 49.00,
                'route_pattern' => '/n/{slug}',
                'has_calendar_ics' => true,
                'customer_summary' => 'Carta de tratamientos filtrable por categoría (manicura, pedicura, acrílico, nail art), selección de especialista y reserva con notas del servicio.',
                'customer_steps' => [
                    'Filtro rápido por categoría de tratamiento y duración real.',
                    'Selección de técnica especialista con disponibilidad al minuto.',
                    'Confirmación con indicaciones previas y botón a Google Calendar.',
                ],
                'wireframe_items' => ['Manicura · Pedicura · Acrílico · Nail Art', 'Agenda individual por especialista', 'Confirmación PDN-XXXX + .ics'],
                'business_summary' => 'Organiza tratamientos por categoría, agenda independiente por especialista e historial de clientas con notas internas privadas.',
                'business_benefits' => [
                    'Protección anti-solapamiento por especialista, fecha y hora.',
                    'Las notas internas sensibles nunca se filtran en el calendario .ics público.',
                    'Control de caja mensual con exportación CSV lista para gestoría.',
                    'Activación inmediata sin apps que instalar ni mantenimiento técnico.',
                ],
            ],
            Module::KEY_PISTAS => [
                'short_label' => 'Pistas Deportivas',
                'fallback_title' => 'Módulo Pistas Deportivas',
                'category_tag' => 'Instalaciones',
                'fallback_price' => 69.00,
                'route_pattern' => '/p/{slug}',
                'has_calendar_ics' => true,
                'customer_summary' => 'Parrilla horaria en vivo para complejos de pádel, fútbol 7 y fútbol 5, indicando pista cubierta/exterior, superficie y tarifa por hora.',
                'customer_steps' => [
                    'Filtro por deporte (Pádel, Fútbol 7, Fútbol 5) y tipo de superficie.',
                    'Parrilla de franjas horarias libres de 08:00 a 22:00.',
                    'Reserva instantánea con código de acceso y evento de calendario.',
                ],
                'wireframe_items' => ['Pádel Panorámica · Cubierta · 24 €/h', 'Parrilla diaria 18:00 / 19:00 / 20:00', 'Confirmación PDP-XXXX + Google Calendar'],
                'business_summary' => 'Gestiona inventario de pistas, tarifas por franja y ocupación diaria desde el panel /app eliminando llamadas repetitivas y dobles reservas.',
                'business_benefits' => [
                    'Restricción única por pista, fecha y hora para cero conflictos en recepción.',
                    'Sincronización directa de reservas en el calendario del club (.ics).',
                    'Ingreso automático en Control de Caja al marcar la pista como completada.',
                    'Escalado inmediato para complejos con múltiples pistas en Mallorca.',
                ],
            ],
            Module::KEY_RESTAURANTE => [
                'short_label' => 'Restaurante',
                'fallback_title' => 'Módulo Restaurante y Carta QR',
                'category_tag' => 'Hostelería',
                'fallback_price' => 59.00,
                'route_pattern' => '/r/{slug}',
                'has_calendar_ics' => true,
                'customer_summary' => 'Carta digital ultrarrápida con filtro de alérgenos UE 1169/2011 y dieta (vegetariano, sin gluten) integrada con reserva de mesa por zona y turno.',
                'customer_steps' => [
                    'Consulta de carta por categorías y exclusión de alérgenos en un toque.',
                    'Reserva de mesa eligiendo comensales, zona (interior/terraza) y turno.',
                    'Confirmación con mesa asignada y evento en Google Calendar.',
                ],
                'wireframe_items' => ['Carta QR · Sin gluten · Filtro alérgenos', 'Reserva 4 pers. · Terraza · 20:30', 'Tarjeta QR imprimible desde /app'],
                'business_summary' => 'Actualiza platos, disponibilidad diaria y alérgenos al segundo, imprime la tarjeta QR de mesas en SVG y gestiona el estado de sala.',
                'business_benefits' => [
                    'Generador integrado de tarjeta QR imprimible en vector desde /app.',
                    'Asignación automática de mesa disponible según capacidad y zona.',
                    'Sincronización de turnos en calendario .ics sin datos sensibles del comensal.',
                    'Exportación CSV de caja mensual compatible con Excel en España.',
                ],
            ],
            Module::KEY_LATINOS => [
                'short_label' => 'Productos Latinos',
                'fallback_title' => 'Módulo Tienda Productos Latinos',
                'category_tag' => 'Catálogo y Pedidos',
                'fallback_price' => 59.00,
                'route_pattern' => '/l/{slug}',
                'has_calendar_ics' => false,
                'customer_summary' => 'Catálogo ágil por categorías con sección de ofertas destacadas, carrito sin registro obligatorio y envío directo del pedido por WhatsApp.',
                'customer_steps' => [
                    'Navegación por despensa, bebidas y congelados con ofertas visibles.',
                    'Carrito en móvil sin contraseñas ni formularios largos.',
                    'Confirmación con código de pedido y mensaje prellenado a WhatsApp.',
                ],
                'wireframe_items' => ['Ofertas destacadas · Harinas · Quesos', 'Carrito sin registro · Zona Palma', 'Confirmación PDL-XXXX + WhatsApp'],
                'business_summary' => 'Controla productos, precios promocionales, stock y flujo de pedidos (pendiente, preparando, entregado) desde un único panel.',
                'business_benefits' => [
                    'Cálculo de totales en servidor y descuento automático de stock al pedir.',
                    'Un clic en "Entregado" registra el ingreso en Tesorería sin duplicados.',
                    'Reducción drástica de errores al recibir pedidos estructurados.',
                    'Exportación CSV de ingresos y gastos lista para la gestoría.',
                ],
            ],
            Module::KEY_DISTRIBUIDORA => [
                'short_label' => 'Distribuidora 24h',
                'fallback_title' => 'Módulo Distribuidora 24h B2B',
                'category_tag' => 'Catálogo B2B',
                'fallback_price' => 79.00,
                'route_pattern' => '/d/{slug}',
                'has_calendar_ics' => false,
                'customer_summary' => 'Portal de pedidos B2B y minorista con "Ofertas de la semana", formato por cajas, stock disponible en tiempo real y franjas de reparto 24h en Mallorca.',
                'customer_steps' => [
                    'Revisión de ofertas semanales, formato caja/garrafa y stock vivo.',
                    'Selección de franja de reparto 24h (mañana, tarde o recogida almacén).',
                    'Confirmación inmediata con código PDD-XXXX y envío por WhatsApp.',
                ],
                'wireframe_items' => ['Ofertas de la semana · Stock real', 'Reparto 24h Mallorca · Mañana / Tarde', 'Pedido B2B PDD-XXXX + WhatsApp'],
                'business_summary' => 'Centraliza pedidos de bares, hoteles y comercios con control de SKU, inventario y trazabilidad de entregas.',
                'business_benefits' => [
                    'Bloqueo automático de artículos sin stock en la web pública.',
                    'Registro automático e idempotente de ventas entregadas en Tesorería.',
                    'Balance mensual y exportación CSV UTF-8 para asesoría fiscal.',
                    'Cero comisiones por pedido: cuota mensual fija y predecible.',
                ],
            ],
            Module::KEY_REFORMAS => [
                'short_label' => 'Reformas',
                'fallback_title' => 'Módulo Reformas y Presupuestos',
                'category_tag' => 'Captación de Leads',
                'fallback_price' => 59.00,
                'route_pattern' => '/ref/{slug}',
                'has_calendar_ics' => false,
                'customer_summary' => 'Escaparate sobrio de obras ejecutadas en Mallorca junto a un estimador orientativo por m² o proyecto que cualifica al cliente antes de la visita técnica.',
                'customer_steps' => [
                    'Exploración de proyectos reales con ubicación y plazo de ejecución.',
                    'Cálculo orientativo inmediato (cocinas, baños, microcemento).',
                    'Envío de solicitud con referencia y enlace directo a WhatsApp.',
                ],
                'wireframe_items' => ['Portfolio proyectos reales en Mallorca', 'Estimador interactivo por m² / proyecto', 'Lead cualificado PDRF-XXXX + WhatsApp'],
                'business_summary' => 'Recibe solicitudes ordenadas con superficie, municipio y rango estimado, y gestiona el embudo comercial (nueva, contactada, presupuestada, aceptada).',
                'business_benefits' => [
                    'Filtra curiosos mostrando referencias orientativas claras desde el primer clic.',
                    'Seguimiento de estados de presupuesto y ficha unificada de clientes.',
                    'Control de caja por certificaciones de obra y compras de material.',
                    'Imagen profesional de alto contraste diferenciada de la competencia.',
                ],
            ],
            Module::KEY_LIMPIEZA => [
                'short_label' => 'Limpieza',
                'fallback_title' => 'Módulo Servicios de Limpieza',
                'category_tag' => 'Servicios Locales',
                'fallback_price' => 49.00,
                'route_pattern' => '/lim/{slug}',
                'has_calendar_ics' => false,
                'customer_summary' => 'Calculadora rápida para limpieza de hogar por horas, fin de obra y check-out de alquiler turístico en Mallorca con fecha preferida y WhatsApp.',
                'customer_steps' => [
                    'Elección de modalidad: hogar, fin de obra o vivienda turística.',
                    'Cálculo automático del importe orientativo y selección de fecha.',
                    'Confirmación inmediata con código PDLM-XXXX y envío a WhatsApp.',
                ],
                'wireframe_items' => ['Hogar · Fin de obra · Alquiler turístico', 'Calculadora horas / vivienda + fecha', 'Solicitud PDLM-XXXX + WhatsApp'],
                'business_summary' => 'Gestiona tarifas por hora o vivienda, centraliza solicitudes por municipio y controla la rentabilidad mensual desde Tesorería.',
                'business_benefits' => [
                    'Ideal para rotación de viviendas vacacionales en Palma, Sóller y Calvià.',
                    'Datos completos del cliente, zona y fecha antes de devolver la llamada.',
                    'Control de caja mensual con exportación CSV lista para la gestoría.',
                    'Alta en minutos con contrato digital eIDAS y domiciliación SEPA.',
                ],
            ],
        ];
    }
}
