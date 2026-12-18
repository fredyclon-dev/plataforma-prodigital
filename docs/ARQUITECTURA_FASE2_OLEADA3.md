# Arquitectura Fase 2 — Oleada 3: Módulo Comercial (/ventas) y Catálogo Interactivo

## 1. Reglas No Negociables
- **Cero regresiones:** Mantener intactos los 8 módulos sectoriales, `tesoreria`, `.ics` y los 38 tests actuales.
- **Principio de Mínimo Privilegio (RBAC):**
  - Añadir mediante nueva migración el campo `is_sales` (boolean, default `false`) en `users`.
  - El panel `/ventas` solo es accesible para usuarios autenticados con `is_sales = true` o `is_superadmin = true`.
  - Un usuario comercial (`is_sales = true`, `is_superadmin = false`) **NO** puede entrar en `/admin` (`403 Forbidden`) ni acceder a datos de tenants reales (`is_demo = false`) en `/app`.
  - El catálogo comercial **NUNCA** debe consultar ni listar tenants reales; todas las consultas filtran estrictamente por `Tenant::where('is_demo', true)`.
- **Estética Anti-IA:** Cumplir estrictamente `docs/DESIGN_SYSTEM.md` (diseño editorial tipo revista impresa moderna, bordes 1px, alto contraste, cero emojis, cero sombras pesadas).

## 2. Funcionalidad del Módulo Comercial (`/ventas`)
- **Acceso:** Ruta `/ventas` (y login dedicado o redirección inteligente tras login si es comercial) + enlace rápido desde `/admin` para el SuperAdmin.
- **Catálogo Interactivo Tipo Revista (Blade + Alpine.js + Tailwind CSS):**
  - Navegación dinámica paso de página: botones Anterior/Siguiente, flechas de teclado, índice rápido por sector y soporte táctil (*swipe* izquierda/derecha) para tablet y móvil.
  - **Portada editorial:** Resumen de la propuesta de valor ProDigital (plataforma modular sin mantenimiento para el cliente, onboarding rápido, soporte local en Mallorca) + bloques destacados de los 2 módulos transversales incluidos/añadibles:
    1. **Sincronización de Calendario (`.ics` / Google Calendar)** sin apps extra.
    2. **Control de Caja y Tesorería** con balance mensual y exportación CSV lista para gestoría.
  - **8 Pliegos Sectoriales (1 por modalidad):** `barberia`, `nails`, `pistas`, `restaurante`, `latinos`, `distribuidora`, `reformas`, `limpieza`.
  - Cada pliego muestra a doble columna (o apilado limpio en móvil):
    - **Bloque "Experiencia Usuario Final":** Qué hace el cliente del negocio, flujo resumido, captura/esquema limpio de la interfaz y botón directo **"Abrir Web Usuario Final"** (`target="_blank"`) apuntando a la ruta pública del tenant demo (`/b/{slug}`, `/n/{slug}`, `/p/{slug}`, `/r/{slug}`, `/l/{slug}`, `/d/{slug}`, `/ref/{slug}`, `/lim/{slug}`).
    - **Bloque "Panel del Negocio y Ventajas":** Qué controla el dueño desde `/app`, beneficios clave (anti-doble reserva, control de caja, exportación gestoría, calendario `.ics`), precio mensual leído desde `modules` y botón **"Iniciar Alta de Cliente"** que lleva a `/registro?module={module_key}` con el módulo preseleccionado.
- **Actualización menor en `/registro`:** Aceptar el parámetro opcional `?module={key}` para preseleccionar automáticamente el módulo elegido desde el catálogo comercial.

## 3. Seeders y Pruebas Automatizadas Obligatorias
- Crear 1 usuario comercial de prueba en `DemoSeeder` (solo `local`/`staging`):
  - `comercial@prodigitalmallorca.com` (`is_sales = true`, `is_superadmin = false`, contraseña vía variable de entorno).
- Garantizar que los 8 sectores tengan su respectivo tenant demo (`is_demo = true`) activo para que todos los enlaces de la revista funcionen en vivo.
- Crear `tests/Feature/SalesModuleTest.php` verificando:
  1. Un usuario `is_sales` accede a `/ventas` (`200 OK`) y ve los 8 sectores demo.
  2. Un usuario `is_sales` recibe `403` en `/admin` y no puede acceder a tenants reales (`is_demo = false`).
  3. Un usuario dueño de negocio normal (`!is_sales && !is_superadmin`) recibe `403` en `/ventas`.
  4. El catálogo en `/ventas` **nunca** expone nombres ni slugs de tenants reales (`is_demo = false`).
  5. `/registro?module=pistas` carga correctamente (`200 OK`) con el módulo preseleccionado.