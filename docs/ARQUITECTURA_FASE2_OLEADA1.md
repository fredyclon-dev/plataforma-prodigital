# Arquitectura Fase 2 — Oleada 1: Módulos de Agenda y Calendario

## 1. Reglas No Negociables
- **Cero regresiones:** No modificar ni romper el módulo `barberia` (`/b/{tenant:slug}`) ni su suite de pruebas actual.
- **Aislamiento Multi-Tenant estricto:** Todas las tablas nuevas llevan `tenant_id` (FK con `cascadeOnDelete`), índice compuesto con `tenant_id`, Trait `BelongsToTenant` (Global Scope) y `Policy` en cada Resource de Filament.
- **Visibilidad condicional en `/app`:** Cada grupo de navegación en Filament (`Uñas y Estética`, `Pistas Deportivas`, `Restaurante`) solo será visible y accesible (`canAccess()`) si el tenant tiene activo ese `module.key` en `tenant_module` con estado `active`.
- **Estética Anti-IA:** Todas las vistas públicas deben cumplir al 100 % `docs/DESIGN_SYSTEM.md` (cero emojis, bordes 1px, tipografía editorial, Mobile-First).

## 2. Actualización del Núcleo (`tenants`)
Añadir mediante nueva migración (no editar migraciones ya ejecutadas):
- `is_demo` (boolean, default `false`): identifica tenants de demostración para el futuro panel `/ventas`.
- `calendar_token` (string 64, unique, nullable): token privado y revocable para suscripción iCalendar (`.ics`).

## 3. Esquema de Base de Datos por Dominio (Tablas Separadas)

### A. Módulo `nails` (Salón de Uñas y Estética)
- `nail_services`: `id`, `tenant_id`, `name`, `category` (manicura, pedicura, acrilico, nail_art), `duration_minutes`, `price`, `is_active`.
- `nail_specialists`: `id`, `tenant_id`, `name`, `specialty`, `is_active`.
- `nail_appointments`: `id`, `tenant_id`, `specialist_id`, `service_id`, `customer_id`, `date`, `start_time`, `end_time`, `status` (confirmed, cancelled, completed), `notes`, `booking_code`.
  - **Restricción anti-solapamiento:** `UNIQUE(tenant_id, specialist_id, date, start_time)`.
- **Web pública:** `/n/{tenant:slug}` (selección de tratamiento → especialista → fecha/hora → confirmación + enlace Google Calendar).

### B. Módulo `pistas` (Complejos Deportivos / Fútbol / Pádel)
- `sports_courts`: `id`, `tenant_id`, `name`, `sport_type` (futbol_7, futbol_5, padel), `surface`, `hourly_rate`, `is_covered` (boolean), `is_active`.
- `court_bookings`: `id`, `tenant_id`, `court_id`, `customer_id`, `date`, `start_time`, `end_time`, `total_price`, `status` (confirmed, cancelled, completed), `booking_code`.
  - **Restricción anti-doble reserva:** `UNIQUE(tenant_id, court_id, date, start_time)`.
- **Web pública:** `/p/{tenant:slug}` (selector de pista y tipo → parrilla horaria disponible por día → reserva rápida + enlace Google Calendar).

### C. Módulo `restaurante` (Carta Digital QR + Reservas de Mesa)
- `restaurant_categories`: `id`, `tenant_id`, `name`, `sort_order`, `is_active`.
- `restaurant_dishes`: `id`, `tenant_id`, `category_id`, `name`, `description`, `price`, `allergens` (json), `is_vegetarian` (boolean), `is_gluten_free` (boolean), `is_available` (boolean).
- `restaurant_tables`: `id`, `tenant_id`, `name`, `capacity`, `zone` (interior, terraza), `is_active`.
- `restaurant_reservations`: `id`, `tenant_id`, `table_id` (nullable), `customer_id`, `date`, `time_slot`, `party_size`, `zone_preference` (interior, terraza, indiferente), `status` (confirmed, cancelled, seated, completed), `notes`, `booking_code`.
- **Web pública:** `/r/{tenant:slug}` (carta digital rápida filtrable por categoría y alérgenos + vista de código QR imprimible desde `/app` + formulario de reserva de mesa con confirmación y enlace Google Calendar).

## 4. Sincronización de Calendario (Transversal)
- **Feed iCalendar (`.ics`) para el negocio:**
  - Ruta: `GET /calendar/{tenant:slug}/{calendar_token}.ics`.
  - Valida que el token coincida con el tenant (si no, `404`).
  - Genera un feed RFC 5545 válido (`text/calendar; charset=utf-8`) con las próximas citas/reservas confirmadas de los módulos activos del tenant (`barberia`, `nails`, `pistas`, `restaurante`).
  - **RGPD:** Incluir solo título del servicio/pista, hora y primer nombre o código de reserva (nunca exponer email, teléfono ni notas sensibles en el feed `.ics` público por token).
  - En `/app`, añadir página/widget "Sincronizar Calendario" con botón para copiar la URL `.ics` (compatible con Google Calendar, Apple Calendar y Outlook) y botón para **regenerar token** (invalida el anterior al instante).
- **Enlace para el cliente final:**
  - En la pantalla de confirmación de reserva (`/b/`, `/n/`, `/p/`, `/r/`), generar botón "Añadir a Google Calendar" (URL directa `https://calendar.google.com/calendar/render?action=TEMPLATE...`) y descarga de evento `.ics` individual.

## 5. Seeders y Pruebas Automatizadas Obligatorias
- Registrar los 3 nuevos módulos en `modules` (`nails`, `pistas`, `restaurante`).
- Crear 1 tenant demo (`is_demo = true`) por cada nuevo sector en `DatabaseSeeder` con datos realistas de Mallorca (Palma, Santa Catalina, Marratxí).
- Ampliar `tests/Feature/` para verificar:
  1. Aislamiento Multi-Tenant (IDOR 403/404) en `nails`, `pistas` y `restaurante`.
  2. Bloqueo de acceso en `/app` y en rutas públicas (`/n/`, `/p/`, `/r/`) cuando el módulo está suspendido.
  3. Protección anti-doble reserva en `nail_appointments` y `court_bookings`.
  4. Feed `.ics` devuelve `200` con token válido, `404` con token inválido y no filtra datos personales sensibles (email/teléfono).