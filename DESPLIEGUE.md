# Guía de Despliegue y Operación — Plataforma SaaS ProDigital

Este documento recoge los comandos de instalación local (Laragon), la creación segura del SuperAdmin inicial mediante variables de entorno, los entornos demo (`local`/`staging`) y el checklist de despliegue en producción (**Hostinger Unlimited · `app.prodigitalmallorca.com`**) vía Git + SSH.

---

## 1. Requisitos de Entorno

- **PHP:** 8.2 o 8.3 con extensiones `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Base de datos:** MySQL 8.0+ (`utf8mb4`).
- **Node.js (compilación de assets):** Node 20+ y npm (Vite + Tailwind CSS + Alpine.js).
- **Document Root del dominio:** debe apuntar obligatoriamente a `/public`.

---

## 2. Arranque en Local (Laragon) y Staging

```sql
CREATE DATABASE IF NOT EXISTS plataforma_prodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Configura en `.env` (nunca en el repositorio):

```env
APP_ENV=local
ADMIN_EMAIL=tu-admin@prodigitalmallorca.com
ADMIN_PASSWORD=<clave-fuerte-generada>
DEMO_USER_PASSWORD=<clave-solo-entorno-local-o-staging>
```

Ejecuta:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan test
```

> **Nota de seguridad:** `DatabaseSeeder` solo siembra `DemoSeeder` en entornos `local`, `staging` y `testing`. En `production` únicamente crea el catálogo de módulos (`modules`) y el SuperAdmin inicial si `ADMIN_EMAIL` y `ADMIN_PASSWORD` están definidos en `.env`. Si se intenta invocar `DemoSeeder` en producción, falla con error explícito.

---

## 3. Rutas Principales y Entornos Demo (solo `local` / `staging`)

### Accesos de Plataforma y Equipo Comercial

| Rol / Entorno | Ruta | Permisos |
| :--- | :--- | :--- |
| **SuperAdmin ProDigital** | `/admin` y `/ventas` | Control total de Tenants, Módulos, Contratos y Catálogo Comercial (creado vía `ADMIN_EMAIL` / `ADMIN_PASSWORD`) |
| **Equipo Comercial (Ventas)** | `/ventas` (`/ventas/login`) | Solo Catálogo Revista y demos (`is_demo = true`); `403` en `/admin` y tenants reales |
| **Onboarding Autoservicio** | `/registro` (`/registro?module={key}`) | Preselecciona modalidad vía `?module=`, firma Yousign y Stripe Checkout |
| **Webhook Stripe** | `POST /api/webhooks/stripe` | Valida HMAC-SHA256 con `STRIPE_WEBHOOK_SECRET` y garantiza idempotencia vía `stripe_events` |

### 8 Entornos Demo para `local` / `staging` (`is_demo = true`, todos con `tesoreria` activa)

Las cuentas demo usan la contraseña definida en `DEMO_USER_PASSWORD` (o una aleatoria si no se define) y **nunca se crean en producción**.

| Módulo (`key`) | Cuota | Negocio Demo (Mallorca) | Panel `/app` | Web Pública | Usuario Demo |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`barberia`** | 20 €/mes | **Barbería Demo Palma** | `/app/barberia-demo-palma` | `/b/barberia-demo-palma` | `demo.barberia@prodigitalmallorca.com` |
| **`nails`** | 20 €/mes | **Atelier Uñas Palma** | `/app/atelier-unas-palma` | `/n/atelier-unas-palma` | `clara@atelierunas.test` |
| **`pistas`** | 20 €/mes | **Club Pistas Marratxí** | `/app/club-pistas-marratxi` | `/p/club-pistas-marratxi` | `xisco@pistasmarratxi.test` |
| **`restaurante`** | 20 €/mes | **Bistró Santa Catalina** | `/app/bistro-santa-catalina` | `/r/bistro-santa-catalina` | `maria@bistrosantacatalina.test` |
| **`latinos`** | 20 €/mes | **Colmado Latino Palma** | `/app/colmado-latino-palma` | `/l/colmado-latino-palma` | `mateo@colmadolatino.test` |
| **`distribuidora`** | 20 €/mes | **Distribuciones Baleares 24h** | `/app/distribuciones-baleares` | `/d/distribuciones-baleares` | `rafa@distbaleares.test` |
| **`reformas`** | 20 €/mes | **Reformas Serra Mallorca** | `/app/reformas-serra-mallorca` | `/ref/reformas-serra-mallorca` | `toni@reformasserra.test` |
| **`limpieza`** | 20 €/mes | **Brisa Limpieza Balear** | `/app/brisa-limpieza-balear` | `/lim/brisa-limpieza-balear` | `laura@brisalimpieza.test` |

### Servicios Transversales

- **Módulo Comercial (`/ventas`):** Revista interactiva paso de página (botones, teclado `←`/`→`, índice rápido y *swipe* táctil) con portada editorial + 8 pliegos sectoriales, enlaces en vivo a las webs demo y botón **"Iniciar Alta de Cliente"** hacia `/registro?module={key}`.
- **Control de Caja y Tesorería (`tesoreria`, 20 €/mes):** `/app/{tenant:slug}/cashflow-movements`, widget de balance mensual y exportación CSV UTF-8 con BOM (`;`) en `GET /app/{tenant:slug}/tesoreria/exportar-csv`.
- **Calendario `.ics` (RGPD):** `GET /calendar/{tenant:slug}/{calendar_token}.ics`, gestión/revocación en `/app/{tenant:slug}/calendar-sync` y botón **"Añadir a Google Calendar"** + `.ics` en las confirmaciones `/b/`, `/n/`, `/p/`, `/r/`.
- **QR Carta Digital imprimible:** `/app/{tenant:slug}/restaurant-menu-qr` (solo módulo `restaurante`).

---

## 4. Checklist de Despliegue en Producción (Hostinger · Git + SSH)

### Paso A — Servidor y `.env`

- [ ] Confirmar PHP >= 8.2, Document Root en `public/`, MySQL 8 en hPanel y SSL activo en `app.prodigitalmallorca.com`.
- [ ] Completar `.env` de producción:
  - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://app.prodigitalmallorca.com`, `APP_TIMEZONE=Europe/Madrid`, `APP_LOCALE=es`.
  - Credenciales MySQL de producción.
  - `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_SANDBOX=false`.
  - `YOUSIGN_API_KEY`, `YOUSIGN_WEBHOOK_SECRET`, `YOUSIGN_API_URL=https://api.yousign.app/v3`, `YOUSIGN_SANDBOX=false`.
  - Correo SMTP (Brevo) con `MAIL_MAILER=smtp` y `MAIL_FROM_ADDRESS` verificado.
  - `ADMIN_EMAIL` y `ADMIN_PASSWORD` temporales para crear el primer SuperAdmin (pueden retirarse del `.env` tras ejecutar el seeder).

### Paso B — Comandos de despliegue y creación del primer SuperAdmin

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force
php artisan filament:assets
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache
```

- [ ] Tras crear el primer SuperAdmin con `php artisan db:seed --force`, retirar `ADMIN_PASSWORD` del `.env` si ya no se necesita.
- [ ] Asegurar `public/build/manifest.json` compilado (`npm ci && npm run build`) y permisos `chmod -R 775 storage bootstrap/cache`.
- [ ] Registrar webhook Stripe en `https://app.prodigitalmallorca.com/api/webhooks/stripe` (`checkout.session.completed`, `invoice.paid`, `invoice.payment_failed`, `customer.subscription.deleted`).
- [ ] Configurar Cron Job en hPanel: `* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1`.

### Paso C — Smoke Test post-despliegue

- [ ] `GET /up` -> `200 OK`.
- [ ] Verificar en BD que no existe ningún tenant `is_demo = true` ni usuarios con contraseñas genéricas.
- [ ] `GET /ventas` redirige a `/ventas/login` sin sesión y bloquea con `403` a dueños de negocio normales.
- [ ] `GET /registro?module=pistas` preselecciona el módulo `pistas`.
- [ ] `GET /calendar/{slug}/invalido.ics` -> `404`; con token válido -> `200` (`text/calendar`) sin email ni teléfono.
- [ ] `GET /app/{slug}/tesoreria/exportar-csv` descarga CSV UTF-8 con BOM solo del tenant autenticado (`403` ante acceso ajeno).
- [ ] `POST /api/webhooks/stripe` sin firma -> `400 Bad Request`; evento duplicado -> `200 OK` con `already_processed`.
