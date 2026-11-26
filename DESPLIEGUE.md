# Guía de Despliegue y Operación — Plataforma SaaS ProDigital (Fase 1)

Este documento recoge los comandos de instalación local (Laragon), las credenciales de prueba para verificar el aislamiento Multi-Tenant y el checklist técnico para que Claude Code despliegue la aplicación en **Hostinger Unlimited (`app.prodigitalmallorca.com`)** vía Git + SSH.

---

## 1. Requisitos de Entorno

- **PHP:** 8.2 o 8.3 con extensiones `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **Base de datos:** MySQL 8.0+ (utf8mb4).
- **Node.js (compilación de assets):** Node 20+ y npm (para compilar Tailwind CSS + Alpine.js con Vite).
- **Document Root del dominio:** debe apuntar obligatoriamente a `/public` (nunca a la raíz del proyecto).

---

## 2. Arranque en Local (Laragon)

1. Crear la base de datos `plataforma_prodigital` en MySQL (HeidiSQL o CLI de Laragon):

```sql
CREATE DATABASE IF NOT EXISTS plataforma_prodigital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Verificar variables en `.env` (ya preconfigurado para Laragon con modo sandbox activo para Stripe y Yousign):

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

4. Ejecutar la suite de pruebas automatizadas (aislamiento multi-tenant, policies, índice anti-doble reserva, onboarding y webhooks Stripe):

```bash
php artisan test
```

---

## 3. Credenciales de Prueba y URLs Locales

| Rol / Entorno | URL | Usuario (Email) | Contraseña | Detalle |
| :--- | :--- | :--- | :--- | :--- |
| **SuperAdmin ProDigital** | `/admin` | `admin@prodigitalmallorca.com` | `ProDigital2026!` | Gestión global de Tenants, Módulos, Contratos y suspensión manual |
| **Barbería 1 (Palma Centro)** | `/app/barberia-tramuntana` | `marc@tramuntana.test` | `Barberia2026!` | Color `#1B4332` · Barberos: Marc Soler, Joan Ripoll |
| **Web pública Barbería 1** | `/b/barberia-tramuntana` | Pública | — | Reservas online Mobile-First |
| **Barbería 2 (Santa Catalina)** | `/app/salon-santa-catalina` | `pau@santacatalina.test` | `Barberia2026!` | Color `#1E293B` · Barberos: Pau Nadal, Tomeu Ferrer |
| **Web pública Barbería 2** | `/b/salon-santa-catalina` | Pública | — | Reservas online Mobile-First |
| **Onboarding Autoservicio** | `/registro` | Alta nueva | — | Flujo completo con Yousign Sandbox + Stripe Checkout Sandbox |
| **Webhook Stripe** | `POST /api/webhooks/stripe` | Firma `Stripe-Signature` | — | Valida HMAC-SHA256 con `STRIPE_WEBHOOK_SECRET` |

### Verificación rápida de aislamiento Multi-Tenant

1. Inicia sesión en `/app` con `marc@tramuntana.test` y comprueba que solo aparecen los barberos (`Marc Soler`, `Joan Ripoll`), servicios y clientes de **Barbería Tramuntana**.
2. Cierra sesión, inicia con `pau@santacatalina.test` y comprueba que solo aparecen los datos de **Salón Santa Catalina**.
3. Entra en `/admin` como SuperAdmin, entra en **Módulos por Negocio** y pulsa **Suspender** en el módulo `barberia` de uno de los negocios: al recargar `/app/{slug}` desaparecerán las opciones del módulo y `/b/{slug}` mostrará el aviso de agenda temporalmente inactiva.

---

## 4. Checklist de Despliegue en Hostinger (para Claude Code vía Git + SSH)

### Paso A — Preparación en servidor Hostinger (SSH)

- [ ] Confirmar versión de PHP CLI en Hostinger (`php -v` >= 8.2; usar `/opt/alt/php83/usr/bin/php` si el binario por defecto es inferior).
- [ ] Clonar el repositorio en el directorio del subdominio `app.prodigitalmallorca.com` (por ejemplo `~/domains/app.prodigitalmallorca.com/app` o estructura estándar de Hostinger).
- [ ] Configurar el **Document Root** del subdominio `app.prodigitalmallorca.com` hacia la carpeta `public/` (o configurar `.htaccess` / symlink si el panel compartido exige `public_html`).
- [ ] Crear base de datos MySQL y usuario dedicado desde hPanel de Hostinger.

### Paso B — Configuración de `.env` en producción

- [ ] Copiar `.env.example` a `.env` y completar:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL=https://app.prodigitalmallorca.com`
  - `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (credenciales hPanel)
  - `STRIPE_KEY=pk_live_...`
  - `STRIPE_SECRET=sk_live_...`
  - `STRIPE_WEBHOOK_SECRET=whsec_...`
  - `STRIPE_SANDBOX=false`
  - `YOUSIGN_API_KEY=...`
  - `YOUSIGN_WEBHOOK_SECRET=...`
  - `YOUSIGN_API_URL=https://api.yousign.app/v3`
  - `YOUSIGN_SANDBOX=false`
  - Configuración SMTP (`MAIL_MAILER=smtp`, host, puerto y credenciales).

### Paso C — Dependencias, compilación y base de datos

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
```

- [ ] Si solo deseas crear el SuperAdmin y el módulo base en producción (sin las 2 barberías de prueba), ejecutar en `tinker` o crear un seeder de producción; para staging con datos demo ejecutar `php artisan db:seed --force`.
- [ ] Compilar assets en local o CI antes de desplegar (`npm ci && npm run build`) y verificar que `public/build/manifest.json` esté desplegado en el servidor si Hostinger no dispone de Node en SSH.
- [ ] Publicar y cachear configuración, rutas y vistas de Laravel + iconos de Filament:

```bash
php artisan filament:assets
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache
```

### Paso D — Permisos, HTTPS y Webhooks externos

- [ ] Verificar permisos de escritura en `storage/` y `bootstrap/cache/` (`chmod -R 775 storage bootstrap/cache`).
- [ ] Activar certificado SSL gratuito en Hostinger y forzar HTTPS en `app.prodigitalmallorca.com`.
- [ ] Registrar el endpoint de webhook en el Dashboard de Stripe:
  - **URL:** `https://app.prodigitalmallorca.com/api/webhooks/stripe`
  - **Eventos obligatorios:**
    - `checkout.session.completed`
    - `invoice.paid`
    - `invoice.payment_failed`
    - `customer.subscription.deleted`
  - Copiar el `Signing secret (whsec_...)` en `STRIPE_WEBHOOK_SECRET` del `.env` y volver a ejecutar `php artisan config:cache`.
- [ ] Configurar Cron Job en hPanel de Hostinger (cada minuto) para el scheduler de Laravel:
  ```bash
  * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
  ```

### Paso E — Verificación post-despliegue (Smoke Test)

- [ ] `GET https://app.prodigitalmallorca.com/up` devuelve `200 OK`.
- [ ] `GET https://app.prodigitalmallorca.com/admin` carga login de SuperAdmin y permite acceder con cuenta `is_superadmin = true`.
- [ ] `GET https://app.prodigitalmallorca.com/registro` carga sin errores de consola y con estilos Tailwind aplicados.
- [ ] `POST https://app.prodigitalmallorca.com/api/webhooks/stripe` sin firma devuelve `400 Bad Request`.
- [ ] Enviar evento de prueba desde Stripe CLI o Dashboard y comprobar respuesta `200 OK`.
- [ ] Verificar que no existe ninguna columna ni almacenamiento de IBAN o tarjeta en MySQL.
