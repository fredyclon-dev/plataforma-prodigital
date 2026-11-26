# Design System — Estándar Visual Anti-IA (ProDigital)

## Objetivo
Eliminar cualquier rastro de "plantilla generada por IA". La interfaz (tanto la web pública `/b/{slug}` como el onboarding) debe transmitir diseño editorial, sobriedad y precisión técnica.

## 1. Prohibiciones Absolutas
- **CERO emojis** en títulos, botones, alertas, menús o listas.
- **CERO degradados neón/morados/azules** en fondos o botones.
- **CERO sombras pesadas** (`shadow-xl`, `shadow-2xl` prohibidos).
- **CERO textos cliché** ("Revoluciona tu negocio", "Experiencia única", "Lleva tu negocio al siguiente nivel"). Usar lenguaje directo, local y orientado a acción.

## 2. Paleta de Color (Editorial de Alto Contraste)
- **Fondo principal:** `#F8F7F4` (blanco hueso) o `#FFFFFF` (blanco puro).
- **Superficies / Tarjetas:** `#FFFFFF` con borde fino `1px solid #E5E5E0`.
- **Texto principal:** `#121212` (carbón profundo).
- **Texto secundario:** `#57534E` (piedra neutro).
- **Acento primario:** Configurable por negocio (por defecto `#1B4332` verde bosque o `#1E293B` azul pizarra). Sin brillos ni saturación artificial.
- **Estados:** Éxito `#15803D`, Alerta `#B45309`, Error `#B91C1C` (en fondos suaves al 10 % de opacidad).

## 3. Tipografía y Espaciado
- **Títulos:** `Space Grotesk` o `Instrument Serif` (tracking ajustado `-0.02em`, peso 600/700).
- **Cuerpo y datos:** `Plus Jakarta Sans` o `Inter` (legibilidad alta en tablas y móviles).
- **Esquinas:** Contenidas (`rounded-md` o `rounded-lg`). Prohibido `rounded-3xl` en tarjetas.
- **Iconografía:** Solo iconos monocromos de trazo fino (`Lucide` o `Heroicons` con `stroke-width="1.5"`).

## 4. Layout y Micro-interacciones
- Priorizar **alineación a la izquierda** y jerarquía clara sobre layouts centrados repetitivos.
- Botones sólidos sobrios con transición limpia (`transition-colors duration-150`) y foco visible para accesibilidad.
- Mobile-First real: en la web pública de reservas, el cliente debe poder elegir servicio, barbero y hora en menos de 4 toques con el pulgar.