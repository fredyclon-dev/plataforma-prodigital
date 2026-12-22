# Plataforma ProDigital — contexto para Claude Code

SaaS multi-tenant de ProDigital Mallorca: un CRM/ERP por módulos para pequeños negocios (barbería, uñas, pistas, restaurante, productos latinos, distribuidora, reformas, limpieza, tesorería). Cada negocio tiene su panel y su web pública. Precio: 20 €/mes por módulo.

Este repositorio es **público**: aquí no van datos del servidor, accesos ni secretos. El estado del proyecto, los entornos y los pendientes están en el Drive de la empresa: `Proyectos/ProDigital Mallorca/ESTADO_PRODIGITAL_<fecha más reciente>.md`.

Habla al propietario (Fredy) en castellano.

## Stack

- Laravel 11, PHP 8.3, MySQL 8 (SQLite en memoria para tests).
- Filament 3, con dos paneles:
  - `admin` en `/admin`, solo para superadmin (`is_superadmin`).
  - `app` en `/app/{tenant:slug}`, el panel de cada negocio.
- Livewire, Vite y Tailwind.

## Arquitectura

- **Multi-tenancy:**
  - El trait `BelongsToTenant` añade un scope global que falla cerrado: sin tenant en `TenantContext` no devuelve nada.
  - Todo modelo de datos de negocio debe usarlo.
  - Hay tests de aislamiento en `tests/Feature/MultiTenantIsolationTest.php`.
- **Módulos:** `App\Models\Module` (constantes `KEY_*`). La relación entre negocio y módulo está en `tenant_module` y guarda el estado (`active`, `suspended`…).
- **Webs públicas** (middleware `tenant.public`): `/b/{slug}` barbería, `/l/{slug}` productos latinos, `/d/{slug}` distribuidora, etc. Ver `routes/web.php`.
- **Alta autoservicio** (`/registro`, `OnboardingController`): datos, contrato, pago y módulo activo.
  - El cobro se hace con Stripe (`app/Services/Billing`) y la firma con Yousign (`app/Services/Contracts`).
  - Los proveedores se eligen en `AppServiceProvider`:
    - Stripe usa el sandbox si `STRIPE_SANDBOX=true`, si no hay clave o si la clave empieza por `sk_test_sandbox_`.
    - Yousign usa el sandbox si `YOUSIGN_SANDBOX=true`, si no hay clave o si empieza por `ys_sandbox_`.
  - **`STRIPE_SANDBOX=true` expone un simulador que activa negocios sin pagar.** No debe usarse en producción.
  - `YousignContractProvider` (modo real) está incompleto. Por ahora solo funciona el sandbox.
- **Webhook de Stripe:** `POST /api/webhooks/stripe`. Es idempotente gracias a la tabla `stripe_events`.
- **Comercial:** `/ventas`, con el rol `is_sales` y su propio login (`sales.login`).
- **Invitados:** un invitado en una ruta con `auth` se redirige al login del panel `app`, o a `sales.login` si está en `/ventas` (`bootstrap/app.php`).
- **Seguridad:**
  - `SecurityHeaders` define la CSP. `form-action` solo permite `'self'` y `https://checkout.stripe.com`.
  - Las fuentes se alojan en local (no se usa Google Fonts).
  - `NoHardcodedPasswordsTest` vigila que no haya contraseñas en el código.

## Comandos

```bash
composer install
npm ci && npm run build     # obligatorio antes de los tests
php artisan test            # 130 tests a 22/12/2026
php artisan migrate --seed  # en local; DemoSeeder crea negocios demo (nunca en producción)
```

Sin `public/build/manifest.json`, unos 46 tests fallan con "Vite manifest not found".

## Forma de trabajar

- Las fases grandes las programa un agente externo (Antigravity) a partir de prompts guardados en Drive. Claude revisa cada PR.
- Cada cambio va en una rama con su PR y tests. **Solo se fusiona con la aprobación explícita de Fredy.**
- Haz commit y push solo cuando se pida. Nada de comandos git destructivos.
- Nunca subas `.env`, `Accesos.md` ni credenciales.
- Las migraciones deben funcionar en MySQL además de SQLite. Pruébalas en staging antes que en producción.
- Despliegue:
  - Producción usa `git pull` en el servidor.
  - Staging se actualiza subiendo un paquete `git archive`.
  - Los detalles están en el documento de estado de Drive y en `DESPLIEGUE.md`.
  - En el servidor, el web root tiene un `index.php` modificado. **Copia solo `public/build`, nunca `public/` entero.**
