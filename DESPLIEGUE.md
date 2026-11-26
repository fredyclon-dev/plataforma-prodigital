# Guía de Despliegue y Operación — Plataforma SaaS ProDigital (Fase 1 + Fase 2 Oleadas 1 y 2)

Este documento recoge los comandos de instalación local (Laragon), las credenciales de prueba y demos de todos los sectores activos (`barberia`, `nails`, `pistas`, `restaurante`, `latinos`, `distribuidora`, `reformas`, `limpieza` + módulo transversal `tesoreria`), las rutas de sincronización iCalendar (`.ics`) y el checklist técnico para desplegar en **Hostinger Unlimited (`app.prodigitalmallorca.com`)** vía Git + SSH.

---

## 1. Requisitos de Entorno

- **PHP:** 8.2 o 8.3 con extensiones `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Base de datos:** MySQL 8.0+ (`utf8mb4`).
- **Node.js (compilación de assets):** Node 20+ y npm (para compilar Tailwind CSS + Alpine.js con Vite).
- **Document Root del dominio:** debe apuntar obligatoriamente a `/public` (nunca a la raíz del proyecto).

---

## 2. Arranque en Local (Laragon)

1. Crear la base de datos `plataforma_prodigital` en MySQL:

```sql
CREATE DATABASE IF NOT EXISTS plataforma_prodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Ejecutar migraciones, seeder, enlace de almacenamiento y compilación de assets:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

3. Ejecutar la suite completa de pruebas automatizadas (Fase 1 + Oleada 1 + Oleada 2 + Tesorería + Calendario `.ics`):

```bash
php artisan test
```

---

## 3. Credenciales de Prueba, Demos y URLs Locales

### Núcleo y Fase 1 (Barbería)

| Rol / Entorno | Panel / Endpoint | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- |
| **SuperAdmin ProDigital** | `/admin` | — | `admin@prodigitalmallorca.com` | `ProDigital2026!` |
| **Barbería Tramuntana** | `/app/barberia-tramuntana` | `/b/barberia-tramuntana` | `marc@tramuntana.test` | `Barberia2026!` |
| **Salón Santa Catalina** | `/app/salon-santa-catalina` | `/b/salon-santa-catalina` | `pau@santacatalina.test` | `Barberia2026!` |
| **Onboarding Autoservicio** | `/registro` | — | Alta nueva (Sandbox) | — |
| **Webhook Stripe** | `POST /api/webhooks/stripe` | — | Firma `Stripe-Signature` | — |

### Fase 2 — Oleada 1: Agenda y Reservas (`is_demo = true`, incluye `tesoreria`)

| Módulo (`key`) | Negocio Demo | Panel `/app` | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`nails`** (49 €/mes) | **Atelier Uñas Palma** | `/app/atelier-unas-palma` | `/n/atelier-unas-palma` | `clara@atelierunas.test` | `Demo2026!` |
| **`pistas`** (69 €/mes) | **Club Pistas Marratxí** | `/app/club-pistas-marratxi` | `/p/club-pistas-marratxi` | `xisco@pistasmarratxi.test` | `Demo2026!` |
| **`restaurante`** (59 €/mes) | **Bistró Santa Catalina** | `/app/bistro-santa-catalina` | `/r/bistro-santa-catalina` | `maria@bistrosantacatalina.test` | `Demo2026!` |

### Fase 2 — Oleada 2: Catálogo, Presupuestos y Control de Caja (`is_demo = true`, incluye `tesoreria`)

| Módulo (`key`) | Negocio Demo | Panel `/app` | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`latinos`** (59 €/mes) | **Colmado Latino Palma** | `/app/colmado-latino-palma` | `/l/colmado-latino-palma` | `mateo@colmadolatino.test` | `Demo2026!` |
| **`distribuidora`** (79 €/mes) | **Distribuciones Baleares 24h** | `/app/distribuciones-baleares` | `/d/distribuciones-baleares` | `rafa@distbaleares.test` | `Demo2026!` |
| **`reformas`** (59 €/mes) | **Reformas Serra Mallorca** | `/app/reformas-serra-mallorca` | `/ref/reformas-serra-mallorca` | `toni@reformasserra.test` | `Demo2026!` |
| **`limpieza`** (49 €/mes) | **Brisa Limpieza Balear** | `/app/brisa-limpieza-balear` | `/lim/brisa-limpieza-balear` | `laura@brisalimpieza.test` | `Demo2026!` |

### Servicios Transversales

- **Control de Caja y Tesorería (`tesoreria`, 29 €/mes):**
  - Gestión de movimientos en `/app/{tenant:slug}/cashflow-movements` y widget de balance mensual en el dashboard.
  - **Exportación CSV para gestoría (UTF-8 con BOM, separador `;`):** `GET /app/{tenant:slug}/tesoreria/exportar-csv` (estrictamente aislada al tenant autenticado).
  - Registro idempotente de ingresos al completar citas (`barberia`, `nails`, `pistas`) o marcar pedidos como entregados (`latinos`, `distribuidora`).
- **Sincronización de Calendario (`.ics`):**
  - Feed privado RGPD: `GET /calendar/{tenant:slug}/{calendar_token}.ics` (gestión y revocación en `/app/{tenant:slug}/calendar-sync`).
  - Evento individual + Google Calendar en todas las confirmaciones (`/b/`, `/n/`, `/p/`, `/r/`).
- **QR Carta Digital imprimible:** `/app/{tenant:slug}/restaurant-menu-qr` (exclusivo para `restaurante`).

---

## 4. Checklist de Despliegue en Hostinger (Git + SSH)

### Paso A — Servidor y `.env`

- [ ] Confirmar PHP >= 8.2, Document Root en `public/`, base de datos MySQL 8 en hPanel y SSL activo en `app.prodigitalmallorca.com`.
- [ ] Completar `.env` de producción (`APP_ENV=production`, `APP_DEBUG=false`, credenciales MySQL, `STRIPE_*` live con `STRIPE_SANDBOX=false`, `YOUSIGN_*` live con `YOUSIGN_SANDBOX=false` y SMTP).

### Paso B — Comandos de despliegue

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
php artisan filament:assets
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache
```

- [ ] Asegurar `public/build/manifest.json` compilado (`npm ci && npm run build`) y permisos `chmod -R 775 storage bootstrap/cache`.
- [ ] Registrar webhook Stripe en `https://app.prodigitalmallorca.com/api/webhooks/stripe` (`checkout.session.completed`, `invoice.paid`, `invoice.payment_failed`, `customer.subscription.deleted`).
- [ ] Configurar Cron Job en hPanel: `* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1`.

### Paso C — Smoke Test post-despliegue

- [ ] `GET /up` -> `200 OK`.
- [ ] Webs públicas `/b/...`, `/n/...`, `/p/...`, `/r/...`, `/l/...`, `/d/...`, `/ref/...`, `/lim/...` cargan sin errores.
- [ ] `GET /calendar/{slug}/invalido.ics` -> `404`; con token válido -> `200` (`text/calendar`) sin email ni teléfono.
- [ ] `GET /app/{slug}/tesoreria/exportar-csv` descarga CSV UTF-8 con BOM solo del tenant autenticado (403 ante acceso ajeno).
- [ ] `POST /api/webhooks/stripe` sin firma -> `400 Bad Request`.
