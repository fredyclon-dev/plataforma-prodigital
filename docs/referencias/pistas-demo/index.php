<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Palma Fútbol 7 Arena — Reserva de Pistas de Fútbol 5 y Fútbol 7 en Palma</title>
  <meta name="description" content="Reserva online tu pista de Fútbol 5 o Fútbol 7 en Palma de Mallorca. Disponibilidad en tiempo real, césped FIFA Quality Pro e iluminación LED." />

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            navy: {
              950: '#060f1e',
              900: '#0b1830',
              800: '#132547',
              700: '#1d3563',
            },
            pitch: {
              400: '#4ade80',
              500: '#22c55e',
              600: '#16a34a',
              700: '#15803d',
            }
          }
        }
      }
    };
  </script>

  <!-- Estilos propios (ruta relativa) -->
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-pitch-500 selection:text-white">

  <!-- Barra superior Sello ProDigital Mallorca -->
  <div class="bg-navy-950 text-slate-200 border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
      <p class="leading-snug">
        Demo interactiva desarrollada por <strong class="text-white font-semibold">ProDigital Mallorca</strong> — ¿Quieres este sistema para tu negocio?
      </p>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20he%20probado%20la%20demo%20de%20reserva%20de%20pistas%20y%20quiero%20informaci%C3%B3n%20para%20mi%20negocio."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 bg-pitch-600 hover:bg-pitch-500 text-white font-semibold px-3 py-1 rounded-full transition text-xs shrink-0"
      >
        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.95L0 24l6.33-1.66a11.86 11.86 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42Zm-8.46 18.3h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.76.99 1-3.66-.24-.38a9.84 9.84 0 0 1-1.51-5.24c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.9 6.99c0 5.46-4.44 9.88-9.88 9.88Zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
        </svg>
        Hablar por WhatsApp
      </a>
    </div>
  </div>

  <!-- Navegación principal -->
  <header class="sticky top-0 z-30 bg-navy-900/95 backdrop-blur border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <a href="#inicio" class="flex items-center gap-2.5 group">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-pitch-500 to-pitch-700 flex items-center justify-center shadow-lg shadow-pitch-600/25">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <line x1="12" y1="5" x2="12" y2="19" />
            <circle cx="12" cy="12" r="2.5" />
          </svg>
        </span>
        <div>
          <span class="font-display font-bold text-white text-lg leading-none block tracking-tight">Palma Fútbol 7 Arena</span>
          <span class="text-[11px] text-pitch-400 font-medium tracking-wide uppercase">Son Castelló · Palma</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-300">
        <a href="#reservar" class="hover:text-white transition">Disponibilidad</a>
        <a href="#tarifas" class="hover:text-white transition">Tarifas</a>
        <a href="#instalaciones" class="hover:text-white transition">Instalaciones</a>
      </nav>

      <a
        href="#reservar"
        class="inline-flex items-center gap-2 bg-pitch-500 hover:bg-pitch-400 text-navy-950 font-bold text-sm px-4 py-2.5 rounded-xl transition shadow-md shadow-pitch-500/20"
      >
        <span>Reservar pista</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
        </svg>
      </a>
    </div>
  </header>

  <!-- Hero: Impacto en 3 segundos -->
  <section id="inicio" class="relative overflow-hidden bg-navy-900 text-white">
    <!-- Imagen de fondo de pista de fútbol con degradado -->
    <div
      class="absolute inset-0 bg-cover bg-center opacity-30"
      style="background-image: url('https://images.unsplash.com/photo-1529900748604-07564a03e7a6?auto=format&fit=crop&w=1600&q=80');"
      aria-hidden="true"
    ></div>
    <div class="absolute inset-0 bg-gradient-to-b from-navy-950/90 via-navy-900/85 to-navy-900 pitch-pattern" aria-hidden="true"></div>

    <div class="relative max-w-6xl mx-auto px-4 pt-10 pb-12 sm:pt-14 sm:pb-16">
      <div class="max-w-2xl">
        <div class="inline-flex items-center gap-2 bg-white/10 border border-white/15 backdrop-blur-sm rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-medium text-pitch-400 mb-5">
          <span class="w-2 h-2 rounded-full bg-pitch-400 pulse-dot"></span>
          Disponibilidad en tiempo real · Abierto 09:00 – 23:00
        </div>

        <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.1] mb-4">
          Reserva tu pista de <span class="text-pitch-400">Fútbol 5</span> o <span class="text-pitch-400">Fútbol 7</span> en 20 segundos
        </h1>

        <p class="text-slate-300 text-base sm:text-lg leading-relaxed mb-7">
          Césped artificial FIFA Quality Pro, iluminación LED profesional y parking gratuito en Palma. Elige fecha, pista y hora sin llamadas ni esperas.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
          <a
            href="#reservar"
            class="inline-flex items-center justify-center gap-2 bg-pitch-500 hover:bg-pitch-400 text-navy-950 font-bold text-base px-6 py-3.5 rounded-xl transition shadow-lg shadow-pitch-500/25"
          >
            Ver horarios disponibles
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </a>
          <a
            href="#tarifas"
            class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-base px-6 py-3.5 rounded-xl transition"
          >
            Consultar tarifas F5 / F7
          </a>
        </div>
      </div>

      <!-- Indicadores rápidos -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-10 pt-8 border-t border-white/10">
        <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
          <p class="font-display text-2xl font-bold text-white">4 Pistas</p>
          <p class="text-xs text-slate-300">2 Fútbol 7 y 2 Fútbol 5</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
          <p class="font-display text-2xl font-bold text-pitch-400">FIFA Pro</p>
          <p class="text-xs text-slate-300">Césped de última generación</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
          <p class="font-display text-2xl font-bold text-white">Focos LED</p>
          <p class="text-xs text-slate-300">Partidos nocturnos hasta 23h</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-3.5">
          <p class="font-display text-2xl font-bold text-pitch-400">100% Online</p>
          <p class="text-xs text-slate-300">Pago online o pago en pista</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Motor Interactivo de Reservas -->
  <main id="reservar" class="max-w-6xl mx-auto px-4 py-10 sm:py-14">

    <!-- Aviso dinámico si la BD MySQL aún no se ha importado -->
    <div id="dbFallbackBanner" class="hidden mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900 shadow-sm">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div class="text-sm">
          <p class="font-bold">Modo demostración sin MySQL activo</p>
          <p class="text-amber-800 mt-0.5">
            La base de datos <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">demo_pistas</code> aún no se ha importado. Puedes probar todo el flujo en vivo (se guarda en memoria en esta sesión). Importa <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database/schema.sql</code> en Laragon/Hostinger para persistencia real.
          </p>
        </div>
      </div>
    </div>

    <!-- Encabezado del reservador -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
      <div>
        <span class="text-xs font-bold uppercase tracking-wider text-pitch-600">Reserva en vivo</span>
        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 mt-1">
          Elige fecha, pista y franja horaria
        </h2>
      </div>

      <!-- Estado de conexión BD -->
      <div id="dbStatusBadge" class="inline-flex items-center gap-2 text-xs font-semibold px-3 py-1.5 rounded-full bg-slate-200 text-slate-700 self-start md:self-auto">
        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
        Comprobando disponibilidad...
      </div>
    </div>

    <!-- Panel de Controles: Fecha + Tipo de pista -->
    <section class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 mb-6">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

        <!-- Selector rápido de 7 días + Datepicker -->
        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between mb-2">
            <label for="datePicker" class="text-xs font-bold uppercase tracking-wider text-slate-500">1. Selecciona el día</label>
            <input
              type="date"
              id="datePicker"
              class="text-xs font-semibold text-navy-900 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-pitch-500 cursor-pointer"
              aria-label="Elegir otra fecha"
            />
          </div>
          <div id="dateStrip" class="flex gap-2 overflow-x-auto no-scrollbar pb-1" role="tablist" aria-label="Selector rápido de fechas">
            <!-- Generado dinámicamente por JS -->
          </div>
        </div>

        <!-- Selector de tipo de pista -->
        <div class="lg:border-l lg:border-slate-200 lg:pl-5 shrink-0">
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">2. Modalidad</p>
          <div class="inline-flex bg-slate-100 p-1 rounded-xl w-full sm:w-auto" role="group" aria-label="Filtrar por tipo de pista">
            <button type="button" data-filter-tipo="ALL" class="filter-tipo-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm font-bold transition bg-navy-900 text-white shadow-sm">
              Todas
            </button>
            <button type="button" data-filter-tipo="F7" class="filter-tipo-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm font-bold transition text-slate-600 hover:text-navy-900">
              Fútbol 7
            </button>
            <button type="button" data-filter-tipo="F5" class="filter-tipo-btn flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm font-bold transition text-slate-600 hover:text-navy-900">
              Fútbol 5
            </button>
          </div>
        </div>
      </div>

      <!-- Leyenda de estados y tarifas -->
      <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-4">
          <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-emerald-50 border border-pitch-500"></span>
            Libre (pulsa para reservar)
          </span>
          <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-rose-50 border border-rose-300"></span>
            Ocupado
          </span>
          <span class="inline-flex items-center gap-1.5">
            <span class="w-3 h-3 rounded bg-slate-100 border border-slate-300"></span>
            Hora pasada
          </span>
        </div>
        <div class="flex flex-wrap items-center gap-3 font-medium">
          <span class="inline-flex items-center gap-1 text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
            ☀️ Diurna: 09:00 – 17:00
          </span>
          <span class="inline-flex items-center gap-1 text-indigo-800 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200">
            🌙 Nocturna LED: 18:00 – 22:00
          </span>
        </div>
      </div>
    </section>

    <!-- Parrilla de Pistas y Horarios -->
    <section id="availabilityGrid" class="space-y-5" aria-live="polite">
      <!-- Skeleton inicial -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6 animate-pulse">
        <div class="h-6 bg-slate-200 rounded w-1/3 mb-4"></div>
        <div class="grid grid-cols-3 sm:grid-cols-7 gap-2.5">
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
          <div class="h-14 bg-slate-100 rounded-xl"></div>
        </div>
      </div>
    </section>

    <!-- Últimas reservas registradas (demostración de persistencia en tiempo real) -->
    <section class="mt-12 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 bg-navy-900 text-white flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="font-display font-bold text-base sm:text-lg">Últimas reservas confirmadas</h3>
          <p class="text-xs text-slate-300">Registro actualizado al instante desde la base de datos del complejo</p>
        </div>
        <button
          type="button"
          id="btnRefreshBookings"
          class="text-xs font-semibold bg-white/10 hover:bg-white/20 text-white px-3 py-1.5 rounded-lg transition"
        >
          Actualizar lista
        </button>
      </div>
      <div id="recentBookingsList" class="divide-y divide-slate-100">
        <p class="p-5 text-sm text-slate-500">Cargando reservas recientes...</p>
      </div>
    </section>

    <!-- Sección de Tarifas claras -->
    <section id="tarifas" class="mt-14">
      <div class="text-center max-w-xl mx-auto mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-pitch-600">Precios transparentes</span>
        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-navy-900 mt-1">Tarifas por hora completa</h2>
        <p class="text-sm text-slate-600 mt-2">Sin cuotas de socio. Incluye vestuarios, duchas, balón oficial y parking gratuito en Son Castelló.</p>
      </div>

      <div class="grid md:grid-cols-2 gap-5">
        <!-- Tarjeta F7 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-navy-900 text-white">FÚTBOL 7</span>
              <span class="text-xs font-semibold text-pitch-600">14 jugadores · 50 × 30 m</span>
            </div>
            <h3 class="font-display text-xl font-bold text-navy-900">Pistas Tramuntana & Bellver LED</h3>
            <p class="text-sm text-slate-600 mt-1">Césped FIFA Quality Pro con opción exterior o semicubierta.</p>
            <div class="grid grid-cols-2 gap-3 mt-5">
              <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-3.5">
                <p class="text-xs font-semibold text-amber-800">☀️ Tarifa Diurna</p>
                <p class="text-[11px] text-amber-700/80">09:00 – 17:00</p>
                <p class="font-display text-2xl font-extrabold text-navy-900 mt-1">desde 52€</p>
              </div>
              <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/80 p-3.5">
                <p class="text-xs font-semibold text-indigo-800">🌙 Tarifa Nocturna</p>
                <p class="text-[11px] text-indigo-700/80">18:00 – 22:00 (LED)</p>
                <p class="font-display text-2xl font-extrabold text-navy-900 mt-1">desde 68€</p>
              </div>
            </div>
          </div>
          <a href="#reservar" data-quick-filter="F7" class="quick-filter-link mt-5 w-full inline-flex items-center justify-center bg-navy-900 hover:bg-navy-800 text-white font-bold text-sm py-3 rounded-xl transition">
            Ver huecos de Fútbol 7
          </a>
        </div>

        <!-- Tarjeta F5 -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-pitch-600 text-white">FÚTBOL 5</span>
              <span class="text-xs font-semibold text-pitch-600">10 jugadores · 38 × 20 m</span>
            </div>
            <h3 class="font-display text-xl font-bold text-navy-900">Pistas Bahía Indoor & Son Castelló</h3>
            <p class="text-sm text-slate-600 mt-1">Ritmo rápido con muros perimetrales, opción cubierta contra lluvia o calor.</p>
            <div class="grid grid-cols-2 gap-3 mt-5">
              <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-3.5">
                <p class="text-xs font-semibold text-amber-800">☀️ Tarifa Diurna</p>
                <p class="text-[11px] text-amber-700/80">09:00 – 17:00</p>
                <p class="font-display text-2xl font-extrabold text-navy-900 mt-1">desde 34€</p>
              </div>
              <div class="rounded-xl bg-indigo-50/70 border border-indigo-200/80 p-3.5">
                <p class="text-xs font-semibold text-indigo-800">🌙 Tarifa Nocturna</p>
                <p class="text-[11px] text-indigo-700/80">18:00 – 22:00 (LED)</p>
                <p class="font-display text-2xl font-extrabold text-navy-900 mt-1">desde 44€</p>
              </div>
            </div>
          </div>
          <a href="#reservar" data-quick-filter="F5" class="quick-filter-link mt-5 w-full inline-flex items-center justify-center bg-pitch-600 hover:bg-pitch-500 text-white font-bold text-sm py-3 rounded-xl transition">
            Ver huecos de Fútbol 5
          </a>
        </div>
      </div>
    </section>

    <!-- Instalaciones -->
    <section id="instalaciones" class="mt-14 bg-navy-900 text-white rounded-3xl p-6 sm:p-10 relative overflow-hidden">
      <div class="absolute inset-0 pitch-pattern opacity-40" aria-hidden="true"></div>
      <div class="relative grid md:grid-cols-3 gap-6 items-center">
        <div class="md:col-span-2">
          <span class="text-xs font-bold uppercase tracking-wider text-pitch-400">Palma de Mallorca</span>
          <h2 class="font-display text-2xl sm:text-3xl font-extrabold mt-1">Todo preparado para tu partido</h2>
          <p class="text-slate-300 text-sm sm:text-base mt-2 max-w-xl">
            Situado en Camí dels Reis / Polígono Son Castelló (a 8 minutos del centro de Palma), con fácil acceso desde la Vía de Cintura.
          </p>
          <div class="grid sm:grid-cols-3 gap-3 mt-6 text-sm">
            <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-white">🚗 Parking Privado</p>
              <p class="text-xs text-slate-300 mt-1">Más de 80 plazas gratuitas junto a las pistas.</p>
            </div>
            <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-white">🚿 Vestuarios Pro</p>
              <p class="text-xs text-slate-300 mt-1">Taquillas individuales y duchas con agua caliente.</p>
            </div>
            <div class="bg-white/10 rounded-xl p-3.5 border border-white/10">
              <p class="font-bold text-white">🍻 Bar & Terraza</p>
              <p class="text-xs text-slate-300 mt-1">Tercer tiempo con pantallas deportivas y cenas de equipo.</p>
            </div>
          </div>
        </div>
        <div class="bg-white/10 border border-white/15 rounded-2xl p-5 backdrop-blur-sm">
          <p class="text-xs uppercase tracking-wider text-pitch-400 font-bold">Horario y Ubicación</p>
          <p class="font-display font-bold text-lg mt-1">Palma Fútbol 7 Arena</p>
          <ul class="text-sm text-slate-200 space-y-2 mt-3">
            <li>📍 C/ Gremi de Sabaters, 42 · Palma</li>
            <li>🕒 Lunes a Domingo: 09:00 – 23:00</li>
            <li>📞 Recepción: 971 00 00 00</li>
          </ul>
          <a href="#reservar" class="mt-4 w-full inline-flex items-center justify-center bg-pitch-500 hover:bg-pitch-400 text-navy-950 font-bold text-sm py-2.5 rounded-xl transition">
            Reservar ahora
          </a>
        </div>
      </div>
    </section>
  </main>

  <!-- Pie de página con Sello ProDigital Mallorca -->
  <footer class="bg-navy-950 text-slate-300 border-t border-white/10 mt-12">
    <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
      <div>
        <p class="font-semibold text-white">
          Demo interactiva desarrollada por <span class="text-pitch-400">ProDigital Mallorca</span> — ¿Quieres este sistema para tu negocio?
        </p>
        <p class="text-xs text-slate-400 mt-1">
          Sistema de reservas online a medida para complejos deportivos, pádel, fútbol y clubes en Mallorca.
        </p>
      </div>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20quiero%20un%20sistema%20de%20reservas%20como%20la%20demo%20de%20Palma%20F%C3%BAtbol%207%20Arena."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 bg-pitch-600 hover:bg-pitch-500 text-white font-bold px-4 py-2.5 rounded-xl transition shrink-0"
      >
        Solicitar presupuesto por WhatsApp
      </a>
    </div>
  </footer>

  <!-- Modal de Confirmación de Reserva y Simulación de Pago -->
  <div id="bookingModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-navy-950/75 backdrop-blur-sm p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col animate-fade-up">

      <!-- Cabecera Modal -->
      <div class="bg-navy-900 text-white px-5 py-4 flex items-center justify-between">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-pitch-400">Confirmar reserva</p>
          <h3 id="modalTitle" class="font-display text-lg font-bold">Reservar pista</h3>
        </div>
        <button type="button" id="btnCloseModal" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition" aria-label="Cerrar ventana">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Cuerpo scrollable -->
      <div class="p-5 overflow-y-auto">

        <!-- Vista 1: Formulario de reserva -->
        <form id="bookingForm" class="space-y-4">
          <!-- Resumen de la franja seleccionada -->
          <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 flex items-center justify-between gap-3">
            <div>
              <p id="summaryPista" class="font-bold text-navy-900 text-base"></p>
              <p id="summaryFechaHora" class="text-sm text-slate-600 mt-0.5"></p>
              <span id="summaryTarifa" class="inline-block mt-1.5 text-[11px] font-bold px-2 py-0.5 rounded-md"></span>
            </div>
            <div class="text-right shrink-0">
              <p class="text-xs text-slate-500">Total 1h</p>
              <p id="summaryPrecio" class="font-display text-2xl font-extrabold text-pitch-600"></p>
            </div>
          </div>

          <!-- Datos del cliente -->
          <div class="grid sm:grid-cols-2 gap-3">
            <div>
              <label for="inputNombre" class="block text-xs font-bold text-slate-700 mb-1">Nombre y apellidos *</label>
              <input
                type="text"
                id="inputNombre"
                required
                minlength="2"
                placeholder="Ej. Marc Serra"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pitch-500 focus:border-pitch-500"
              />
            </div>
            <div>
              <label for="inputTelefono" class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
              <input
                type="tel"
                id="inputTelefono"
                required
                minlength="6"
                placeholder="Ej. 612 345 678"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pitch-500 focus:border-pitch-500"
              />
            </div>
          </div>

          <div class="grid sm:grid-cols-2 gap-3">
            <div>
              <label for="inputEmail" class="block text-xs font-bold text-slate-700 mb-1">Email (opcional)</label>
              <input
                type="email"
                id="inputEmail"
                placeholder="jugador@email.com"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pitch-500 focus:border-pitch-500"
              />
            </div>
            <div>
              <label for="inputNotas" class="block text-xs font-bold text-slate-700 mb-1">Notas (opcional)</label>
              <input
                type="text"
                id="inputNotas"
                placeholder="Ej. Necesitamos petos"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pitch-500 focus:border-pitch-500"
              />
            </div>
          </div>

          <!-- Selección de método de pago -->
          <div>
            <p class="text-xs font-bold text-slate-700 mb-2">Método de pago</p>
            <div class="grid sm:grid-cols-2 gap-2.5">
              <label class="relative flex items-start gap-2.5 p-3 rounded-xl border-2 border-pitch-500 bg-emerald-50/40 cursor-pointer payment-option">
                <input type="radio" name="metodo_pago" value="online" checked class="mt-1 accent-pitch-600" />
                <div>
                  <span class="block text-sm font-bold text-navy-900">💳 Pago online (Demo)</span>
                  <span class="block text-[11px] text-slate-600">Simula Bizum / Tarjeta y confirma al instante</span>
                </div>
              </label>

              <label class="relative flex items-start gap-2.5 p-3 rounded-xl border-2 border-slate-200 hover:border-slate-300 cursor-pointer payment-option">
                <input type="radio" name="metodo_pago" value="pista" class="mt-1 accent-pitch-600" />
                <div>
                  <span class="block text-sm font-bold text-navy-900">🏟️ Pago en pista</span>
                  <span class="block text-[11px] text-slate-600">Bloquea el horario y paga en recepción</span>
                </div>
              </label>
            </div>
          </div>

          <!-- Error de formulario -->
          <div id="formError" class="hidden rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold p-3"></div>

          <!-- Botón confirmar -->
          <button
            type="submit"
            id="btnSubmitBooking"
            class="w-full bg-pitch-600 hover:bg-pitch-500 disabled:opacity-60 text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-pitch-600/20 flex items-center justify-center gap-2 text-sm sm:text-base"
          >
            <span id="btnSubmitText">Confirmar y bloquear pista</span>
          </button>
        </form>

        <!-- Vista 2: Comprobante de reserva confirmada -->
        <div id="bookingSuccess" class="hidden text-center py-2 space-y-4">
          <div class="w-16 h-16 rounded-full bg-emerald-100 text-pitch-600 flex items-center justify-center mx-auto">
            <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-pitch-600">¡Horario bloqueado con éxito!</p>
            <h4 class="font-display text-2xl font-extrabold text-navy-900 mt-1">Reserva confirmada</h4>
            <p class="text-xs text-slate-500 mt-1">Código de reserva: <strong id="confirmCode" class="font-mono text-sm text-navy-900 bg-slate-100 px-2 py-0.5 rounded"></strong></p>
          </div>

          <div id="confirmDetails" class="text-left rounded-2xl bg-slate-50 border border-slate-200 p-4 text-sm space-y-1.5">
            <!-- Rellenado dinámicamente -->
          </div>

          <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
            <a
              id="btnShareWhatsapp"
              href="#"
              target="_blank"
              rel="noopener noreferrer"
              class="flex-1 inline-flex items-center justify-center gap-2 bg-pitch-600 hover:bg-pitch-500 text-white font-bold text-sm py-3 px-4 rounded-xl transition"
            >
              Compartir por WhatsApp
            </a>
            <button
              type="button"
              id="btnFinishModal"
              class="flex-1 bg-navy-900 hover:bg-navy-800 text-white font-bold text-sm py-3 px-4 rounded-xl transition"
            >
              Ver parrilla actualizada
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Lógica principal ES6+ (ruta relativa) -->
  <script src="assets/js/app.js"></script>
</body>
</html>
