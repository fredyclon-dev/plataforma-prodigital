# Guía de Despliegue y Operación — Plataforma SaaS ProDigital (Fase 1 + Fase 2 Oleada 1)

Este documento recoge los comandos de instalación local (Laragon), las credenciales de prueba y demos de los 4 sectores activos (`barberia`, `nails`, `pistas`, `restaurante`), las rutas de sincronización iCalendar (`.ics`) y el checklist técnico para desplegar en **Hostinger Unlimited (`app.prodigitalmallorca.com`)** vía Git + SSH.

---

## 1. Requisitos de Entorno

- **PHP:** 8.2 o 8.3 con extensiones `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Base de datos:** MySQL 8.0+ (`utf8mb4`).
- **Node.js (compilación de assets):** Node 20+ y npm (para compilar Tailwind CSS + Alpine.js con Vite).
- **Document Root del dominio:** debe apuntar obligatoriamente a `/public` (nunca a la raíz del proyecto).

---

## 2. Arranque en Local (Laragon)

1. Crear la base de datos `plataforma_prodigital` en MySQL (HeidiSQL o CLI de Laragon):

```sql
CREATE DATABASE IF NOT EXISTS plataforma_prodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Verificar variables en `.env` (preconfigurado para Laragon con modo sandbox activo para Stripe y Yousign):

```env
APP_URL=http://plataforma-prodigital.test
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=plataforma_prodigital
DB_USERNAME=root
DB_PASSWORD=

STRIPE_SANDBOX=true
YOUSIGN_SANDBOX=true
```

3. Ejecutar migraciones, seeder, enlace de almacenamiento y compilación de assets:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

4. Ejecutar la suite de pruebas automatizadas (aislamiento multi-tenant en los 4 módulos, policies, protección anti-doble reserva, onboarding, webhooks Stripe y feed `.ics` RGPD):

```bash
php artisan test
```

---

## 3. Credenciales de Prueba, Demos y URLs Locales

### Plataforma y Fase 1 (Barbería)

| Rol / Entorno | URL | Usuario (Email) | Contraseña | Detalle |
| :--- | :--- | :--- | :--- | :--- |
| **SuperAdmin ProDigital** | `/admin` | `admin@prodigitalmallorca.com` | `ProDigital2026!` | Gestión global de Tenants, Módulos, Contratos y suspensión manual |
| **Barbería 1 (Palma Centro)** | `/app/barberia-tramuntana` | `marc@tramuntana.test` | `Barberia2026!` | Color `#1B4332` · Web pública: `/b/barberia-tramuntana` |
| **Barbería 2 (Santa Catalina)** | `/app/salon-santa-catalina` | `pau@santacatalina.test` | `Barberia2026!` | Color `#1E293B` · Web pública: `/b/salon-santa-catalina` |
| **Onboarding Autoservicio** | `/registro` | Alta nueva | — | Flujo completo con Yousign Sandbox + Stripe Checkout Sandbox |
| **Webhook Stripe** | `POST /api/webhooks/stripe` | Firma `Stripe-Signature` | — | Valida HMAC-SHA256 con `STRIPE_WEBHOOK_SECRET` |

### Fase 2 — Oleada 1: Tenants Demo en Mallorca (`is_demo = true`)

| Módulo (`key`) | Negocio Demo | Panel `/app` | Web Pública | Usuario (Email) | Contraseña |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`nails`** (49 €/mes) | **Atelier Uñas Palma** | `/app/atelier-unas-palma` | `/n/atelier-unas-palma` | `clara@atelierunas.test` | `Demo2026!` |
| **`pistas`** (69 €/mes) | **Club Pistas Marratxí** | `/app/club-pistas-marratxi` | `/p/club-pistas-marratxi` | `xisco@pistasmarratxi.test` | `Demo2026!` |
| **`restaurante`** (59 €/mes) | **Bistró Santa Catalina** | `/app/bistro-santa-catalina` | `/r/bistro-santa-catalina` | `maria@bistrosantacatalina.test` | `Demo2026!` |

### Sincronización de Calendario (Transversal) y QR Carta

- **Feed privado iCalendar (`.ics`) por negocio:** `GET /calendar/{tenant:slug}/{calendar_token}.ics`
  - Cumplimiento RGPD: expone únicamente servicio/pista/mesa, horario, nombre de pila y código de reserva (nunca email, teléfono ni notas sensibles).
  - Gestión y revocación instantánea de token desde `/app/{tenant:slug}` (widget **Sincronizar Calendario**) y en `/app/{tenant:slug}/calendar-sync`.
- **Descarga de evento `.ics` individual para clientes:** `GET /calendar/{tenant:slug}/evento/{module}/{bookingCode}.ics` + botón directo **"Añadir a Google Calendar"** en las 4 pantallas de confirmación (`/b/`, `/n/`, `/p/`, `/r/`).
- **QR Carta Digital imprimible (solo módulo `restaurante`):** `/app/{tenant:slug}/restaurant-menu-qr`.

---

## 4. Verificación Rápida de Aislamiento Multi-Tenant

1. Entra en `/app` con `clara@atelierunas.test` (`nails`): en la barra lateral solo aparece el grupo **Uñas y Estética** (nunca Barbería, Pistas ni Restaurante).
2. Entra en `/app` con `xisco@pistasmarratxi.test` (`pistas`): solo aparece **Pistas Deportivas** y las pistas de Marratxí.
3. Entra en `/app` con `maria@bistrosantacatalina.test` (`restaurante`): aparece **Restaurante** (Reservas, Categorías, Platos, Mesas y **QR Carta Imprimible**).
4. Desde `/admin` -> **Módulos por Negocio**, suspende cualquier módulo en 1 clic: el grupo desaparece de `/app/{slug}` (403 si se accede por URL directa) y la web pública (`/b/`, `/n/`, `/p/`, `/r/`) muestra el aviso de agenda temporalmente inactiva.

---

## 5. Checklist de Despliegue en Hostinger (Git + SSH)

### Paso A — Preparación en servidor Hostinger (SSH)

- [ ] Confirmar versión de PHP CLI en Hostinger (`php -v` >= 8.2; usar `/opt/alt/php83/usr/bin/php` si el binario por defecto es inferior).
- [ ] Clonar el repositorio en el directorio del subdominio `app.prodigitalmallorca.com`.
- [ ] Configurar el **Document Root** hacia la carpeta `public/`.
- [ ] Crear base de datos MySQL y usuario dedicado desde hPanel de Hostinger.

### Paso B — Configuración de `.env` en producción

- [ ] Copiar `.env.example` a `.env` y completar:
  - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://app.prodigitalmallorca.com`
  - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
  - `STRIPE_KEY=pk_live_...`, `STRIPE_SECRET=sk_live_...`, `STRIPE_WEBHOOK_SECRET=whsec_...`, `STRIPE_SANDBOX=false`
  - `YOUSIGN_API_KEY=...`, `YOUSIGN_WEBHOOK_SECRET=...`, `YOUSIGN_API_URL=https://api.yousign.app/v3`, `YOUSIGN_SANDBOX=false`
  - Configuración SMTP (`MAIL_MAILER=smtp`, host, puerto y credenciales).

### Paso C — Dependencias, compilación y base de datos

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
```

- [ ] Compilar assets en local o CI antes de desplegar (`npm ci && npm run build`) y confirmar `public/build/manifest.json`.
- [ ] Publicar y cachear configuración, rutas, vistas e iconos:

```bash
php artisan filament:assets
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache
```

### Paso D — Permisos, HTTPS y Webhooks externos

- [ ] Verificar permisos en `storage/` y `bootstrap/cache/` (`chmod -R 775 storage bootstrap/cache`).
- [ ] Activar SSL y forzar HTTPS en `app.prodigitalmallorca.com`.
- [ ] Registrar el webhook en Stripe Dashboard (`https://app.prodigitalmallorca.com/api/webhooks/stripe`) para los eventos `checkout.session.completed`, `invoice.paid`, `invoice.payment_failed`, `customer.subscription.deleted`.
- [ ] Configurar Cron Job en hPanel (cada minuto):
  ```bash
  * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
  ```

### Paso E — Smoke Test post-despliegue

- [ ] `GET /up` devuelve `200 OK`.
- [ ] `GET /admin` restringe acceso solo a `is_superadmin = true`.
- [ ] `GET /b/...`, `/n/...`, `/p/...`, `/r/...` cargan con estilos Tailwind y sin errores de consola.
- [ ] `GET /calendar/{slug}/token-falso.ics` devuelve `404` y con token válido devuelve `200` (`text/calendar`) sin correos ni teléfonos.
- [ ] `POST /api/webhooks/stripe` sin firma devuelve `400 Bad Request`.
