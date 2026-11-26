# Guía de Despliegue y Operación — Plataforma SaaS ProDigital (Fase 1 + Fase 2 Completa: Oleadas 1, 2 y 3)

Este documento recoge los comandos de instalación local (Laragon), las credenciales de acceso para SuperAdmin, Equipo Comercial (`/ventas`), negocios piloto y los **8 entornos demo en Mallorca (`is_demo = true`)**, además del checklist de despliegue en **Hostinger Unlimited (`app.prodigitalmallorca.com`)** vía Git + SSH.

---

## 1. Requisitos de Entorno

- **PHP:** 8.2 o 8.3 con extensiones `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Base de datos:** MySQL 8.0+ (`utf8mb4`).
- **Node.js (compilación de assets):** Node 20+ y npm (Vite + Tailwind CSS + Alpine.js).
- **Document Root del dominio:** debe apuntar obligatoriamente a `/public`.

---

## 2. Arranque en Local (Laragon)

```sql
CREATE DATABASE IF NOT EXISTS plataforma_prodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan test
```

---

## 3. Credenciales y URLs Locales

### Accesos de Plataforma y Equipo Comercial

| Rol / Entorno | Ruta | Usuario (Email) | Contraseña | Permisos |
| :--- | :--- | :--- | :--- | :--- |
| **SuperAdmin ProDigital** | `/admin` y `/ventas` | `admin@prodigitalmallorca.com` | `ProDigital2026!` | Control total de Tenants, Módulos, Contratos y Catálogo Comercial |
| **Equipo Comercial (Ventas)** | `/ventas` (`/ventas/login`) | `comercial@prodigitalmallorca.com` | `Ventas2026!` | Solo Catálogo Revista y demos (`is_demo = true`); `403` en `/admin` y tenants reales |
| **Onboarding Autoservicio** | `/registro` (`/registro?module={key}`) | Alta nueva | — | Preselecciona modalidad vía `?module=`, firma Yousign Sandbox y Stripe Checkout Sandbox |
| **Webhook Stripe** | `POST /api/webhooks/stripe` | Firma `Stripe-Signature` | — | Valida HMAC-SHA256 con `STRIPE_WEBHOOK_SECRET` |

### Negocios Piloto (Tenants Reales de Prueba, `is_demo = false`)

| Negocio | Panel `/app` | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- |
| **Barbería Tramuntana** | `/app/barberia-tramuntana` | `/b/barberia-tramuntana` | `marc@tramuntana.test` | `Barberia2026!` |
| **Salón Santa Catalina** | `/app/salon-santa-catalina` | `/b/salon-santa-catalina` | `pau@santacatalina.test` | `Barberia2026!` |

### 8 Entornos Demo para el Catálogo Comercial `/ventas` (`is_demo = true`, todos con `tesoreria` activa)

| Módulo (`key`) | Cuota | Negocio Demo (Mallorca) | Panel `/app` | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **`barberia`** | 49 €/mes | **Barbería Demo Palma** | `/app/barberia-demo-palma` | `/b/barberia-demo-palma` | `demo.barberia@prodigitalmallorca.com` | `Demo2026!` |
| **`nails`** | 49 €/mes | **Atelier Uñas Palma** | `/app/atelier-unas-palma` | `/n/atelier-unas-palma` | `clara@atelierunas.test` | `Demo2026!` |
| **`pistas`** | 69 €/mes | **Club Pistas Marratxí** | `/app/club-pistas-marratxi` | `/p/club-pistas-marratxi` | `xisco@pistasmarratxi.test` | `Demo2026!` |
| **`restaurante`** | 59 €/mes | **Bistró Santa Catalina** | `/app/bistro-santa-catalina` | `/r/bistro-santa-catalina` | `maria@bistrosantacatalina.test` | `Demo2026!` |
| **`latinos`** | 59 €/mes | **Colmado Latino Palma** | `/app/colmado-latino-palma` | `/l/colmado-latino-palma` | `mateo@colmadolatino.test` | `Demo2026!` |
| **`distribuidora`** | 79 €/mes | **Distribuciones Baleares 24h** | `/app/distribuciones-baleares` | `/d/distribuciones-baleares` | `rafa@distbaleares.test` | `Demo2026!` |
| **`reformas`** | 59 €/mes | **Reformas Serra Mallorca** | `/app/reformas-serra-mallorca` | `/ref/reformas-serra-mallorca` | `toni@reformasserra.test` | `Demo2026!` |
| **`limpieza`** | 49 €/mes | **Brisa Limpieza Balear** | `/app/brisa-limpieza-balear` | `/lim/brisa-limpieza-balear` | `laura@brisalimpieza.test` | `Demo2026!` |

### Servicios Transversales

- **Módulo Comercial (`/ventas`):** Revista interactiva paso de página (botones, teclado `←`/`→`, índice rápido y *swipe* táctil) con portada editorial + 8 pliegos sectoriales, enlaces en vivo a las webs demo y botón **"Iniciar Alta de Cliente"** hacia `/registro?module={key}`.
- **Control de Caja y Tesorería (`tesoreria`, 29 €/mes):** `/app/{tenant:slug}/cashflow-movements`, widget de balance mensual y exportación CSV UTF-8 con BOM (`;`) en `GET /app/{tenant:slug}/tesoreria/exportar-csv`.
- **Calendario `.ics` (RGPD):** `GET /calendar/{tenant:slug}/{calendar_token}.ics`, gestión/revocación en `/app/{tenant:slug}/calendar-sync` y botón **"Añadir a Google Calendar"** + `.ics` en las confirmaciones `/b/`, `/n/`, `/p/`, `/r/`.
- **QR Carta Digital imprimible:** `/app/{tenant:slug}/restaurant-menu-qr` (solo módulo `restaurante`).

---

## 4. Checklist de Despliegue en Hostinger (Git + SSH)

### Paso A — Servidor y `.env`

- [ ] Confirmar PHP >= 8.2, Document Root en `public/`, MySQL 8 en hPanel y SSL activo en `app.prodigitalmallorca.com`.
- [ ] Completar `.env` de producción (`APP_ENV=production`, `APP_DEBUG=false`, credenciales MySQL, `STRIPE_*` live con `STRIPE_SANDBOX=false`, `YOUSIGN_*` live con `YOUSIGN_SANDBOX=false`, SMTP).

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
- [ ] `GET /ventas` redirige a `/ventas/login` sin sesión, permite entrada a `comercial@prodigitalmallorca.com` y bloquea con `403` a dueños de negocio normales.
- [ ] Comercial logueado recibe `403` en `/admin` y nunca ve tenants reales (`is_demo = false`) en `/ventas`.
- [ ] `GET /registro?module=pistas` preselecciona el módulo `pistas`.
- [ ] `GET /calendar/{slug}/invalido.ics` -> `404`; con token válido -> `200` (`text/calendar`) sin email ni teléfono.
- [ ] `GET /app/{slug}/tesoreria/exportar-csv` descarga CSV UTF-8 con BOM solo del tenant autenticado (`403` ante acceso ajeno).
- [ ] `POST /api/webhooks/stripe` sin firma -> `400 Bad Request`.
