<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Baleares Barber Club — Barbería Premium y Reserva de Turnos en Palma</title>
  <meta name="description" content="Reserva tu turno online en Baleares Barber Club (Santa Catalina, Palma). Cortes signature, arreglo de barba con toalla caliente y confirmación por WhatsApp." />

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            matte: {
              950: '#09090b',
              900: '#111114',
              800: '#19191e',
              700: '#25252d',
              600: '#34343f',
            },
            copper: {
              300: '#ebc191',
              400: '#dfa76a',
              500: '#c88a4b',
              600: '#a66c31',
              700: '#855322',
            }
          }
        }
      }
    };
  </script>

  <!-- Estilos propios (ruta relativa) -->
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="bg-matte-950 text-zinc-100 antialiased selection:bg-copper-500 selection:text-matte-950">

  <!-- Barra superior Sello ProDigital Mallorca -->
  <div class="bg-black text-zinc-300 border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
      <p class="leading-snug">
        Demo interactiva desarrollada por <strong class="text-white font-semibold">ProDigital Mallorca</strong> — ¿Quieres este sistema para tu negocio?
      </p>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20he%20probado%20la%20demo%20de%20barber%C3%ADa%20(Baleares%20Barber%20Club)%20y%20quiero%20informaci%C3%B3n%20para%20mi%20negocio."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 bg-copper-500 hover:bg-copper-400 text-matte-950 font-bold px-3 py-1 rounded-full transition text-xs shrink-0"
      >
        Hablar por WhatsApp
      </a>
    </div>
  </div>

  <!-- Header -->
  <header class="sticky top-0 z-30 bg-matte-950/95 backdrop-blur border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <a href="#inicio" class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-copper-400 to-copper-700 flex items-center justify-center shadow-lg shadow-copper-500/20 text-matte-950">
          <!-- Icono tijeras/navaja minimalista -->
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="6" cy="6" r="3" />
            <circle cx="6" cy="18" r="3" />
            <line x1="20" y1="4" x2="8.12" y2="15.88" />
            <line x1="14.47" y1="14.48" x2="20" y2="20" />
            <line x1="8.12" y1="8.12" x2="12" y2="12" />
          </svg>
        </span>
        <div>
          <span class="font-serif-display font-bold text-white text-lg leading-none block tracking-wide">Baleares Barber Club</span>
          <span class="text-[11px] text-copper-400 font-semibold tracking-widest uppercase">Santa Catalina · Palma</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-zinc-400">
        <a href="#agendar" class="hover:text-copper-300 transition">Reservar turno</a>
        <a href="#agenda-vivo" class="hover:text-copper-300 transition">Agenda en vivo</a>
        <a href="#club" class="hover:text-copper-300 transition">El Club</a>
      </nav>

      <a
        href="#agendar"
        class="inline-flex items-center gap-2 bg-copper-500 hover:bg-copper-400 text-matte-950 font-bold text-sm px-4 py-2.5 rounded-xl transition shadow-md shadow-copper-500/20"
      >
        Pedir cita
      </a>
    </div>
  </header>

  <!-- Hero: Impacto en 3 segundos -->
  <section id="inicio" class="relative overflow-hidden bg-matte-900 border-b border-white/10">
    <div
      class="absolute inset-0 bg-cover bg-center opacity-25"
      style="background-image: url('https://images.unsplash.com/photo-1585747860715-2ba37e788b70?auto=format&fit=crop&w=1600&q=80');"
      aria-hidden="true"
    ></div>
    <div class="absolute inset-0 bg-gradient-to-b from-matte-950/90 via-matte-950/80 to-matte-950 barber-grid" aria-hidden="true"></div>

    <div class="relative max-w-6xl mx-auto px-4 pt-10 pb-12 sm:pt-14 sm:pb-16">
      <div class="max-w-2xl">
        <div class="inline-flex items-center gap-2 bg-copper-500/10 border border-copper-500/30 rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-copper-300 mb-5">
          <span class="w-2 h-2 rounded-full bg-copper-400 pulse-gold"></span>
          Turnos en tiempo real · Mar–Sáb 09:30 – 20:30
        </div>

        <h1 class="font-serif-display text-3xl sm:text-5xl font-bold tracking-tight leading-[1.12] text-white mb-4">
          El arte del corte clásico y <span class="text-copper-400">barba ritual</span> en Palma
        </h1>

        <p class="text-zinc-300 text-base sm:text-lg leading-relaxed mb-7">
          Reserva tu sillón en 30 segundos eligiendo servicio, barbero y hora libre. Registro automático de tu ficha de cliente y confirmación lista para WhatsApp.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
          <a
            href="#agendar"
            class="inline-flex items-center justify-center gap-2 bg-copper-500 hover:bg-copper-400 text-matte-950 font-bold text-base px-6 py-3.5 rounded-xl transition shadow-lg shadow-copper-500/20"
          >
            Reservar mi turno ahora
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </a>
          <a
            href="#agenda-vivo"
            class="inline-flex items-center justify-center gap-2 bg-white/5 hover:bg-white/10 border border-white/15 text-zinc-100 font-semibold text-base px-6 py-3.5 rounded-xl transition"
          >
            Ver agenda y clientes en vivo
          </a>
        </div>
      </div>

      <!-- Métricas de confianza -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-white/10">
        <div class="bg-matte-800/70 border border-white/10 rounded-xl p-3.5">
          <p class="font-serif-display text-2xl font-bold text-copper-400">4.9 ★</p>
          <p class="text-xs text-zinc-400">+640 reseñas en Palma</p>
        </div>
        <div class="bg-matte-800/70 border border-white/10 rounded-xl p-3.5">
          <p class="font-serif-display text-2xl font-bold text-white">3 Barberos</p>
          <p class="text-xs text-zinc-400">Especialistas en fade y navaja</p>
        </div>
        <div class="bg-matte-800/70 border border-white/10 rounded-xl p-3.5">
          <p class="font-serif-display text-2xl font-bold text-copper-400">0 Esperas</p>
          <p class="text-xs text-zinc-400">Turnos exactos sin solapes</p>
        </div>
        <div class="bg-matte-800/70 border border-white/10 rounded-xl p-3.5">
          <p class="font-serif-display text-2xl font-bold text-white">WhatsApp</p>
          <p class="text-xs text-zinc-400">Confirmación en un toque</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Sistema de Agendamiento Paso a Paso -->
  <main id="agendar" class="max-w-6xl mx-auto px-4 py-10 sm:py-14">

    <!-- Banner modo respaldo si MySQL aún no está conectado -->
    <div id="dbFallbackBanner" class="hidden mb-6 rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 text-amber-200">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div class="text-sm">
          <p class="font-bold text-amber-300">Modo demostración sin MySQL activo</p>
          <p class="text-amber-200/90 mt-0.5">
            La base de datos <code class="bg-black/40 px-1.5 py-0.5 rounded font-mono text-xs">demo_barberia</code> aún no se ha importado. Puedes probar todo el flujo paso a paso en memoria. Importa <code class="bg-black/40 px-1.5 py-0.5 rounded font-mono text-xs">database/schema.sql</code> para persistencia real.
          </p>
        </div>
      </div>
    </div>

    <!-- Cabecera del agendador -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-copper-400">Reserva online paso a paso</span>
        <h2 class="font-serif-display text-2xl sm:text-3xl font-bold text-white mt-1">
          Agenda tu próximo corte o ritual de barba
        </h2>
      </div>
      <div id="dbStatusBadge" class="inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-matte-800 border border-white/10 text-zinc-300 self-start md:self-auto">
        <span class="w-2 h-2 rounded-full bg-zinc-400"></span>
        Cargando catálogo...
      </div>
    </div>

    <!-- Indicador de pasos -->
    <div class="grid grid-cols-4 gap-2 mb-6" role="tablist" aria-label="Pasos de la reserva">
      <button type="button" data-goto-step="1" class="step-pill text-left p-3 rounded-xl border transition bg-copper-500/15 border-copper-500 text-white">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-copper-400">Paso 1</span>
        <span class="block text-xs sm:text-sm font-bold truncate">Servicio</span>
      </button>
      <button type="button" data-goto-step="2" class="step-pill text-left p-3 rounded-xl border transition bg-matte-900 border-white/10 text-zinc-400">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-zinc-500">Paso 2</span>
        <span class="block text-xs sm:text-sm font-bold truncate">Barbero</span>
      </button>
      <button type="button" data-goto-step="3" class="step-pill text-left p-3 rounded-xl border transition bg-matte-900 border-white/10 text-zinc-400">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-zinc-500">Paso 3</span>
        <span class="block text-xs sm:text-sm font-bold truncate">Fecha y hora</span>
      </button>
      <button type="button" data-goto-step="4" class="step-pill text-left p-3 rounded-xl border transition bg-matte-900 border-white/10 text-zinc-400">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-zinc-500">Paso 4</span>
        <span class="block text-xs sm:text-sm font-bold truncate">Confirmar</span>
      </button>
    </div>

    <!-- Contenedor principal: Flujo + Resumen lateral -->
    <div class="grid lg:grid-cols-12 gap-6 items-start">

      <!-- Columna izquierda: Pasos activos -->
      <div class="lg:col-span-8 bg-matte-900 border border-white/10 rounded-2xl p-5 sm:p-6 shadow-xl">

        <!-- PASO 1: Servicios -->
        <section id="step1" class="step-panel animate-fade-slide">
          <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
              <h3 class="font-serif-display text-xl font-bold text-white">1. Selecciona tu servicio</h3>
              <p class="text-xs text-zinc-400 mt-0.5">Elige el tratamiento para calcular la duración exacta del turno.</p>
            </div>
            <div class="inline-flex bg-matte-800 p-1 rounded-xl border border-white/10 text-xs">
              <button type="button" data-cat="ALL" class="cat-filter-btn px-3 py-1.5 rounded-lg font-bold bg-copper-500 text-matte-950 transition">Todos</button>
              <button type="button" data-cat="Cabello" class="cat-filter-btn px-3 py-1.5 rounded-lg font-bold text-zinc-400 hover:text-white transition">Cabello</button>
              <button type="button" data-cat="Barba" class="cat-filter-btn px-3 py-1.5 rounded-lg font-bold text-zinc-400 hover:text-white transition">Barba</button>
              <button type="button" data-cat="Packs" class="cat-filter-btn px-3 py-1.5 rounded-lg font-bold text-zinc-400 hover:text-white transition">Packs</button>
            </div>
          </div>

          <div id="servicesList" class="grid sm:grid-cols-2 gap-3">
            <div class="h-28 rounded-xl bg-matte-800 animate-pulse"></div>
            <div class="h-28 rounded-xl bg-matte-800 animate-pulse"></div>
          </div>
        </section>

        <!-- PASO 2: Barberos -->
        <section id="step2" class="step-panel hidden animate-fade-slide">
          <div class="flex items-center justify-between gap-3 mb-5">
            <div>
              <h3 class="font-serif-display text-xl font-bold text-white">2. Elige tu barbero</h3>
              <p class="text-xs text-zinc-400 mt-0.5">Cada profesional gestiona su propia agenda en tiempo real.</p>
            </div>
            <button type="button" data-prev-step="1" class="text-xs font-semibold text-copper-400 hover:text-copper-300">← Cambiar servicio</button>
          </div>

          <div id="barbersList" class="grid sm:grid-cols-3 gap-3.5">
            <!-- Generado por JS -->
          </div>
        </section>

        <!-- PASO 3: Fecha y Hora -->
        <section id="step3" class="step-panel hidden animate-fade-slide">
          <div class="flex items-center justify-between gap-3 mb-5">
            <div>
              <h3 class="font-serif-display text-xl font-bold text-white">3. Selecciona día y hora</h3>
              <p id="step3Subtitle" class="text-xs text-zinc-400 mt-0.5">Consultando huecos libres...</p>
            </div>
            <button type="button" data-prev-step="2" class="text-xs font-semibold text-copper-400 hover:text-copper-300">← Cambiar barbero</button>
          </div>

          <!-- Selector de fecha -->
          <div class="mb-5">
            <div class="flex items-center justify-between mb-2">
              <label for="datePicker" class="text-xs font-bold uppercase tracking-wider text-zinc-400">Día de la cita</label>
              <input
                type="date"
                id="datePicker"
                class="text-xs font-semibold text-white bg-matte-800 border border-white/15 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-copper-500 cursor-pointer"
                aria-label="Elegir fecha"
              />
            </div>
            <div id="dateStrip" class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
              <!-- 7 días generados por JS -->
            </div>
          </div>

          <!-- Parrilla de horas libres -->
          <div id="slotsContainer" class="space-y-4">
            <!-- Generado por JS -->
          </div>
        </section>

        <!-- PASO 4: Datos del cliente y confirmación -->
        <section id="step4" class="step-panel hidden animate-fade-slide">
          <div id="clientFormWrapper">
            <div class="flex items-center justify-between gap-3 mb-5">
              <div>
                <h3 class="font-serif-display text-xl font-bold text-white">4. Tus datos para confirmar</h3>
                <p class="text-xs text-zinc-400 mt-0.5">Te registramos automáticamente en nuestra ficha de clientes para agilizar futuras visitas.</p>
              </div>
              <button type="button" data-prev-step="3" class="text-xs font-semibold text-copper-400 hover:text-copper-300">← Cambiar hora</button>
            </div>

            <form id="appointmentForm" class="space-y-4">
              <div class="grid sm:grid-cols-2 gap-3.5">
                <div>
                  <label for="inputNombre" class="block text-xs font-bold text-zinc-300 mb-1.5">Nombre completo *</label>
                  <input
                    type="text"
                    id="inputNombre"
                    required
                    minlength="2"
                    placeholder="Ej. Jaume Obrador"
                    class="w-full rounded-xl bg-matte-800 border border-white/15 px-3.5 py-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-copper-500"
                  />
                </div>
                <div>
                  <label for="inputTelefono" class="block text-xs font-bold text-zinc-300 mb-1.5">Teléfono / WhatsApp *</label>
                  <input
                    type="tel"
                    id="inputTelefono"
                    required
                    minlength="6"
                    placeholder="Ej. 611 234 890"
                    class="w-full rounded-xl bg-matte-800 border border-white/15 px-3.5 py-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-copper-500"
                  />
                </div>
              </div>

              <div class="grid sm:grid-cols-2 gap-3.5">
                <div>
                  <label for="inputEmail" class="block text-xs font-bold text-zinc-300 mb-1.5">Email (opcional)</label>
                  <input
                    type="email"
                    id="inputEmail"
                    placeholder="cliente@email.com"
                    class="w-full rounded-xl bg-matte-800 border border-white/15 px-3.5 py-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-copper-500"
                  />
                </div>
                <div>
                  <label for="inputNotas" class="block text-xs font-bold text-zinc-300 mb-1.5">Preferencias / notas (opcional)</label>
                  <input
                    type="text"
                    id="inputNotas"
                    placeholder="Ej. Fade medio, barba corta"
                    class="w-full rounded-xl bg-matte-800 border border-white/15 px-3.5 py-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-copper-500"
                  />
                </div>
              </div>

              <div id="formError" class="hidden rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs font-semibold p-3"></div>

              <button
                type="submit"
                id="btnConfirmCita"
                class="w-full bg-copper-500 hover:bg-copper-400 disabled:opacity-60 text-matte-950 font-bold py-3.5 rounded-xl transition shadow-lg shadow-copper-500/20 text-sm sm:text-base"
              >
                Confirmar cita y bloquear turno
              </button>
            </form>
          </div>

          <!-- Vista de confirmación exitosa lista para WhatsApp -->
          <div id="confirmationView" class="hidden text-center py-3 space-y-5 animate-fade-slide">
            <div class="w-16 h-16 rounded-full bg-copper-500/20 border border-copper-400/50 text-copper-400 flex items-center justify-center mx-auto">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </div>

            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-copper-400">¡Turno confirmado!</span>
              <h3 class="font-serif-display text-2xl sm:text-3xl font-bold text-white mt-1">Te esperamos en el club</h3>
              <p class="text-xs text-zinc-400 mt-1">
                Código de cita: <strong id="confirmCode" class="font-mono text-sm text-copper-300 bg-matte-800 border border-white/10 px-2.5 py-0.5 rounded"></strong>
              </p>
              <div id="confirmClientBadge" class="mt-2"></div>
            </div>

            <div id="confirmSummary" class="text-left rounded-2xl bg-matte-800/80 border border-white/10 p-4 sm:p-5 text-sm space-y-2 max-w-md mx-auto">
              <!-- Rellenado dinámicamente -->
            </div>

            <div class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto pt-1">
              <a
                id="btnWhatsappConfirm"
                href="#"
                target="_blank"
                rel="noopener noreferrer"
                class="flex-1 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition"
              >
                Enviar cita por WhatsApp
              </a>
              <button
                type="button"
                id="btnNewBooking"
                class="flex-1 bg-matte-800 hover:bg-matte-700 border border-white/15 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition"
              >
                Agendar otra cita
              </button>
            </div>
          </div>
        </section>
      </div>

      <!-- Columna derecha: Ticket / Resumen en vivo -->
      <aside class="lg:col-span-4 bg-matte-900 border border-copper-500/30 rounded-2xl p-5 sticky top-20">
        <div class="flex items-center justify-between border-b border-white/10 pb-3 mb-4">
          <h3 class="font-serif-display text-lg font-bold text-white">Tu reserva</h3>
          <span class="text-[11px] font-bold uppercase tracking-wider text-copper-400">Pago en local</span>
        </div>

        <dl class="space-y-3 text-sm">
          <div class="flex justify-between gap-2">
            <dt class="text-zinc-400">Servicio</dt>
            <dd id="ticketServicio" class="font-semibold text-white text-right">Sin seleccionar</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="text-zinc-400">Duración</dt>
            <dd id="ticketDuracion" class="font-semibold text-zinc-200 text-right">—</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="text-zinc-400">Barbero</dt>
            <dd id="ticketBarbero" class="font-semibold text-white text-right">Sin seleccionar</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="text-zinc-400">Fecha</dt>
            <dd id="ticketFecha" class="font-semibold text-zinc-200 text-right capitalize">—</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="text-zinc-400">Hora</dt>
            <dd id="ticketHora" class="font-semibold text-copper-400 text-right">—</dd>
          </div>
        </dl>

        <div class="mt-5 pt-4 border-t border-white/10 flex items-baseline justify-between">
          <span class="text-xs uppercase tracking-wider font-bold text-zinc-400">Total estimado</span>
          <span id="ticketPrecio" class="font-serif-display text-2xl font-bold text-copper-400">0€</span>
        </div>

        <p class="text-[11px] text-zinc-500 mt-4 leading-relaxed">
          Cancelación gratuita hasta 2 horas antes. Al confirmar, tu turno queda bloqueado al instante para el barbero seleccionado.
        </p>
      </aside>
    </div>

    <!-- Agenda en vivo y CRM de Clientes -->
    <section id="agenda-vivo" class="mt-12 bg-matte-900 border border-white/10 rounded-2xl overflow-hidden">
      <div class="px-5 py-4 bg-matte-800/90 border-b border-white/10 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="font-serif-display font-bold text-lg text-white">Últimas citas y fichas de clientes</h3>
          <p class="text-xs text-zinc-400">Base de datos actualizada en vivo · <strong id="totalClientesBadge" class="text-copper-400">— clientes registrados</strong></p>
        </div>
        <button
          type="button"
          id="btnRefreshCitas"
          class="text-xs font-semibold bg-white/5 hover:bg-white/10 border border-white/10 text-zinc-200 px-3 py-1.5 rounded-lg transition"
        >
          Actualizar agenda
        </button>
      </div>
      <div id="recentCitasList" class="divide-y divide-white/5">
        <p class="p-5 text-sm text-zinc-400">Cargando agenda...</p>
      </div>
    </section>

    <!-- Sección El Club / Ubicación -->
    <section id="club" class="mt-12 bg-gradient-to-br from-matte-900 to-matte-800 border border-white/10 rounded-3xl p-6 sm:p-10">
      <div class="grid md:grid-cols-3 gap-6 items-center">
        <div class="md:col-span-2">
          <span class="text-xs font-bold uppercase tracking-widest text-copper-400">Santa Catalina · Palma de Mallorca</span>
          <h2 class="font-serif-display text-2xl sm:text-3xl font-bold text-white mt-1">Una experiencia pensada al detalle</h2>
          <p class="text-zinc-300 text-sm sm:text-base mt-2 max-w-xl">
            Café de especialidad o refresco de cortesía en cada visita, sillones Takara Belmont y cosmética masculina seleccionada.
          </p>
          <div class="grid sm:grid-cols-3 gap-3 mt-6 text-sm">
            <div class="bg-black/30 border border-white/10 rounded-xl p-3.5">
              <p class="font-bold text-copper-300">🥃 Cortesía Club</p>
              <p class="text-xs text-zinc-400 mt-1">Café espresso o bebida fría incluida con tu turno.</p>
            </div>
            <div class="bg-black/30 border border-white/10 rounded-xl p-3.5">
              <p class="font-bold text-copper-300">🧴 Ficha Personal</p>
              <p class="text-xs text-zinc-400 mt-1">Recordamos tu estilo, degradado y productos favoritos.</p>
            </div>
            <div class="bg-black/30 border border-white/10 rounded-xl p-3.5">
              <p class="font-bold text-copper-300">📲 Recordatorio</p>
              <p class="text-xs text-zinc-400 mt-1">Resumen instantáneo listo para guardar en WhatsApp.</p>
            </div>
          </div>
        </div>
        <div class="bg-black/40 border border-copper-500/25 rounded-2xl p-5">
          <p class="text-xs uppercase tracking-widest text-copper-400 font-bold">Horario y Dirección</p>
          <p class="font-serif-display font-bold text-lg text-white mt-1">Baleares Barber Club</p>
          <ul class="text-sm text-zinc-300 space-y-2 mt-3">
            <li>📍 C/ Sant Magí, 38 · Santa Catalina, Palma</li>
            <li>🕒 Mar–Sáb: 09:30 – 14:00 · 15:30 – 20:30</li>
            <li>📞 Teléfono: 971 00 00 02</li>
          </ul>
          <a href="#agendar" class="mt-4 w-full inline-flex items-center justify-center bg-copper-500 hover:bg-copper-400 text-matte-950 font-bold text-sm py-2.5 rounded-xl transition">
            Pedir cita online
          </a>
        </div>
      </div>
    </section>
  </main>

  <!-- Pie de página Sello ProDigital Mallorca -->
  <footer class="bg-black text-zinc-400 border-t border-white/10 mt-12">
    <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
      <div>
        <p class="font-semibold text-white">
          Demo interactiva desarrollada por <span class="text-copper-400">ProDigital Mallorca</span> — ¿Quieres este sistema para tu negocio?
        </p>
        <p class="text-xs text-zinc-500 mt-1">
          Sistema de turnos online y base de datos de clientes para barberías y peluquerías en Mallorca.
        </p>
      </div>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20quiero%20un%20sistema%20de%20citas%20como%20Baleares%20Barber%20Club."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 bg-copper-500 hover:bg-copper-400 text-matte-950 font-bold px-4 py-2.5 rounded-xl transition shrink-0"
      >
        Solicitar presupuesto por WhatsApp
      </a>
    </div>
  </footer>

  <!-- Lógica principal ES6+ (ruta relativa) -->
  <script src="assets/js/app.js"></script>
</body>
</html>
