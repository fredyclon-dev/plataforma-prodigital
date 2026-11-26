# Arquitectura Fase 2 — Oleada 2: Catálogo, Presupuestos y Control de Caja

## 1. Reglas No Negociables
- **Cero regresiones:** Mantener al 100 % intactos los módulos de Fase 1 (`barberia`) y Oleada 1 (`nails`, `pistas`, `restaurante`, `.ics`) junto con sus 26 tests.
- **Aislamiento Multi-Tenant estricto:** Todas las tablas nuevas llevan `tenant_id` (FK con `cascadeOnDelete`), índice compuesto iniciando por `tenant_id`, Trait `BelongsToTenant` (Global Scope *fail-closed*) y `Policy` en cada Resource de Filament.
- **Visibilidad condicional en `/app`:** Cada grupo de navegación solo es accesible (`canAccess()`) si el tenant tiene activo su `module.key` en `tenant_module` con estado `active`.
- **Estética Anti-IA:** Todas las vistas públicas deben cumplir `docs/DESIGN_SYSTEM.md` (cero emojis, bordes 1px, tipografía editorial, Mobile-First).

## 2. Dominio Catálogo y Pedidos (`latinos` y `distribuidora`)
Tablas separadas para evitar mezclar productos con citas o mesas, diferenciadas por `module_key` (`latinos` | `distribuidora`):
- `catalog_categories`: `id`, `tenant_id`, `module_key`, `name`, `sort_order`, `is_active`.
- `catalog_products`: `id`, `tenant_id`, `module_key`, `category_id`, `name`, `sku`, `description`, `unit_label` (ej. "Caja 12 uds", "Paquete 500g"), `price`, `promo_price` (nullable), `is_weekly_offer` (boolean), `stock_qty` (integer), `is_active`.
- `catalog_orders`: `id`, `tenant_id`, `module_key`, `customer_id`, `order_code`, `delivery_zone`, `delivery_slot` (ej. "Mañana 9-13h", "24h"), `subtotal`, `total`, `status` (pending, confirmed, preparing, delivered, cancelled), `notes`.
- `catalog_order_items`: `id`, `tenant_id`, `order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `line_total`.
- **Webs públicas:**
  - `/l/{tenant:slug}` (`latinos`): catálogo filtrable por categoría, sección destacada de ofertas, carrito sin registro obligatorio, confirmación con enlace a WhatsApp.
  - `/d/{tenant:slug}` (`distribuidora`): catálogo B2B/minorista con "Ofertas de la semana", indicador de stock disponible, franja de reparto 24h en Mallorca y confirmación por WhatsApp.

## 3. Dominio Presupuestos y Servicios (`reformas` y `limpieza`)
Tablas separadas para captación de leads cualificados y trabajos realizados, diferenciadas por `module_key` (`reformas` | `limpieza`):
- `service_packages`: `id`, `tenant_id`, `module_key`, `name`, `unit_type` (m2, hora, vivienda, proyecto), `base_price`, `description`, `is_active`.
- `portfolio_projects`: `id`, `tenant_id`, `module_key`, `title`, `location`, `summary`, `completion_days`, `is_featured`.
- `quote_requests`: `id`, `tenant_id`, `module_key`, `customer_id`, `quote_code`, `service_type`, `estimated_area_or_hours`, `location_zone`, `preferred_date` (nullable), `estimated_budget` (decimal, nullable), `status` (new, contacted, quoted, won, lost), `details`.
- **Webs públicas:**
  - `/ref/{tenant:slug}` (`reformas`): escaparate de proyectos realizados + estimador orientativo rápido (cocinas, reformas, suelos especiales) + solicitud de presupuesto.
  - `/lim/{tenant:slug}` (`limpieza`): calculadora rápida por tipo de vivienda/servicio (hogar, fin de obra, turístico) + solicitud de fecha y envío a WhatsApp.

## 4. Módulo Transversal: Control de Caja y Tesorería (`tesoreria`)
No es contabilidad fiscal (ni Verifactu ni modelos AEAT); es control operativo de ingresos y gastos exportable para gestoría.
- `cashflow_movements`: `id`, `tenant_id`, `type` (`income` | `expense`), `category` (ej. "Servicios", "Pedidos", "Proveedores", "Alquiler", "Suministros", "Otros"), `concept`, `amount` (decimal 10,2), `movement_date` (date), `payment_method` (cash, card, transfer, sepa), `source_type` (nullable, ej. `appointment`, `catalog_order`, `manual`), `source_id` (nullable), `notes`.
- **Automatización limpia:** Cuando una cita/reserva (`barberia`, `nails`, `pistas`) pasa a estado `completed` o un pedido (`catalog_orders`) pasa a `delivered`, ofrecer acción o registro automático opcional en `cashflow_movements` (idempotente por `source_type` + `source_id` para evitar duplicados).
- **Panel `/app`:**
  - Widget de resumen mensual (Ingresos, Gastos, Balance neto).
  - Tabla filtrable por rango de fechas, tipo y método de pago.
  - **Exportación CSV** (UTF-8 con BOM para abrir directo en Excel en España sin romper tildes ni euros) filtrada estrictamente al `tenant_id` activo, lista para enviar a la gestoría.

## 5. Seeders y Pruebas Automatizadas Obligatorias
- Registrar en `modules`: `latinos`, `distribuidora`, `reformas`, `limpieza`, `tesoreria`.
- Crear 4 tenants demo (`is_demo = true`) con datos realistas de Mallorca y activar `tesoreria` en los tenants demo para poder enseñar el balance y la exportación.
- Ampliar `tests/Feature/` (`Wave2ModulesTest.php` y `CashflowTest.php`) para verificar:
  1. Aislamiento Multi-Tenant (IDOR 403/404) en `catalog_orders`, `quote_requests` y `cashflow_movements`.
  2. Bloqueo de acceso en `/app` y rutas públicas (`/l/`, `/d/`, `/ref/`, `/lim/`) cuando el módulo está suspendido.
  3. Exportación CSV de tesorería contiene exclusivamente movimientos del tenant autenticado (nunca filas de otro tenant).
  4. Idempotencia al registrar ingresos automáticos desde pedidos/citas completadas (no duplica el movimiento si se ejecuta dos veces).