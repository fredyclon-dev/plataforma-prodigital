# Arquitectura Fase 1 — Plataforma SaaS ProDigital (Marca Blanca)

## 1. Stack Técnico y Entorno
- **Backend & Core:** Laravel 11 (PHP 8.2 / 8.3) + MySQL 8.
- **Paneles (SuperAdmin y Negocio):** Filament 3.
  - `/admin`: Panel exclusivo SuperAdmin (ProDigital).
  - `/app`: Panel Multi-Tenant para cada negocio cliente.
  - `/b/{tenant:slug}`: Web pública de reservas del negocio (Mobile-First).
- **Frontend público:** Blade + Tailwind CSS + Alpine.js (sin SPA pesadas para máxima velocidad en Hostinger).
- **Infraestructura:** Desarrollo en Laragon (`plataforma-prodigital.test`), despliegue futuro por Git + SSH en Hostinger Unlimited (`app.prodigitalmallorca.com`).

## 2. Regla de Seguridad Crítica: Aislamiento Multi-Tenant
- Estrategia: **Base de datos única con columna `tenant_id` obligatoria** en todas las tablas operativas.
- Implementación obligatoria en Laravel/Filament:
  - Configurar `->tenant(Tenant::class, slugAttribute: 'slug')` en el panel `/app`.
  - Aplicar un Trait `BelongsToTenant` con **Global Scope** en todos los modelos de negocio para inyectar automáticamente `WHERE tenant_id = ?` y asignar `tenant_id` al crear registros.
  - Prohibido exponer IDs secuenciales sin validar pertenencia al `tenant_id` activo (Policy obligatoria en cada Resource).

## 3. Esquema de Base de Datos (MySQL)
### Núcleo Común
- `tenants`: `id`, `name`, `slug` (unique), `nif`, `email`, `phone`, `brand_color`, `logo_path`, `status` (pending, active, suspended), `stripe_customer_id`, `subscription_status`, `timestamps`.
- `users`: `id`, `name`, `email` (unique), `password`, `is_superadmin` (boolean, default false), `timestamps`.
- `tenant_user`: `tenant_id`, `user_id`, `role` (owner, staff).
- `modules`: `id`, `key` (unique, ej. `barberia`), `name`, `monthly_price` (decimal), `is_active`.
- `tenant_module`: `tenant_id`, `module_id`, `status` (active, suspended), `activated_at`.
- `contracts`: `id`, `tenant_id`, `provider` (yousign), `external_id`, `status` (draft, sent, signed), `signed_at`, `pdf_url`.

### Módulo Piloto: Barbería (`barberia`)
- `barber_services`: `id`, `tenant_id`, `name`, `duration_minutes`, `price`, `is_active`.
- `barbers`: `id`, `tenant_id`, `name`, `specialty`, `is_active`.
- `customers`: `id`, `tenant_id`, `name`, `phone`, `email`, `notes`.
- `appointments`: `id`, `tenant_id`, `barber_id`, `service_id`, `customer_id`, `date`, `start_time`, `end_time`, `status` (confirmed, cancelled, completed), `booking_code`.
  - **Restricción crítica:** Índice `UNIQUE(tenant_id, barber_id, date, start_time)` para impedir dobles reservas.

## 4. Onboarding, Firma y Cobros (RGPD & eIDAS)
- **Regla bancaria:** Nunca almacenar IBAN ni datos de tarjeta en MySQL.
- **Variables en `.env`:** `APP_NAME`, `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `YOUSIGN_API_KEY`, `YOUSIGN_WEBHOOK_SECRET`.
- **Flujo Autoservicio (Fase 1):**
  1. Negocio se registra (`/registro`) -> Crea `tenant` (`status=pending`) + `user` (`owner`).
  2. Elige módulo (`barberia`) -> Genera solicitud de firma vía servicio desacoplado `ContractService` (adaptador Yousign + modo sandbox/mock en local).
  3. Firma completada -> Redirige a Stripe Checkout (suscripción con SEPA Direct Debit / Tarjeta).
  4. **Webhooks (`/api/webhooks/stripe`):**
     - `checkout.session.completed` / `invoice.paid` -> Activa `tenant` y `tenant_module`.
     - `invoice.payment_failed` / `customer.subscription.deleted` -> Suspende `tenant_module` automáticamente.
- **Control SuperAdmin:** El administrador puede activar/suspender cualquier `tenant_module` manualmente desde `/admin` sin tocar código.