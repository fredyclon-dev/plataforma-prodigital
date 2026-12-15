<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Brasa &amp; Mar Palma — Carta Digital QR y Reserva de Mesa en La Lonja</title>
  <meta name="description" content="Carta digital interactiva con filtro de alérgenos, código QR de mesa y reserva online en Brasa & Mar Palma (La Lonja, Mallorca)." />

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            charcoal: {
              950: '#0d0d0f',
              900: '#141417',
              800: '#1e1e22',
              700: '#2a2a30',
            },
            bone: {
              50: '#faf8f3',
              100: '#f2ede2',
              200: '#e6decb',
            },
            gold: {
              300: '#ebd4a3',
              400: '#dfc184',
              500: '#c8a45e',
              600: '#a6823f',
            }
          }
        }
      }
    };
  </script>

  <!-- Generador ligero de QR en cliente (con fallback automático si falla CDN) -->
  <script defer src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>

  <!-- Estilos propios (ruta relativa) -->
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body class="bg-bone-50 text-charcoal-900 antialiased selection:bg-gold-300 selection:text-charcoal-950">

  <!-- Barra superior Sello ProDigital Mallorca -->
  <div class="bg-charcoal-950 text-bone-100 border-b border-gold-500/20">
    <div class="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
      <p class="leading-snug">
        Demo interactiva desarrollada por <strong class="text-white font-semibold">ProDigital Mallorca</strong> — ¿Quieres este sistema para tu negocio?
      </p>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20he%20probado%20la%20demo%20de%20restaurante%20con%20carta%20QR%20(Brasa%20%26%20Mar%20Palma)%20y%20quiero%20informaci%C3%B3n%20para%20mi%20negocio."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 bg-gold-500 hover:bg-gold-400 text-charcoal-950 font-bold px-3 py-1 rounded-full transition text-xs shrink-0"
      >
        Hablar por WhatsApp
      </a>
    </div>
  </div>

  <!-- Navegación -->
  <header class="sticky top-0 z-30 bg-charcoal-900/95 backdrop-blur border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-2.5">
        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-gold-400 to-gold-600 flex items-center justify-center text-charcoal-950 font-editorial font-bold text-xl shadow-md">
          B&amp;M
        </span>
        <div>
          <span class="font-editorial font-bold text-bone-50 text-xl leading-none block tracking-wide">Brasa &amp; Mar Palma</span>
          <span class="text-[10px] text-gold-400 font-bold tracking-[0.2em] uppercase">La Lonja · Mallorca</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-bone-200/80">
        <a href="#carta" class="hover:text-gold-300 transition">Carta Digital</a>
        <a href="#reservar" class="hover:text-gold-300 transition">Reservar Mesa</a>
        <a href="#ubicacion" class="hover:text-gold-300 transition">Horarios</a>
      </nav>

      <div class="flex items-center gap-2">
        <button
          type="button"
          id="btnOpenQrHeader"
          class="inline-flex items-center gap-1.5 bg-white/10 hover:bg-white/15 border border-gold-500/40 text-gold-300 font-semibold text-xs sm:text-sm px-3 py-2 rounded-xl transition"
          title="Ver código QR de la carta para mesa"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h2m2 0h2m-6 3h6m-6-6h2m4 0v2" />
          </svg>
          <span class="hidden sm:inline">QR Carta</span>
        </button>
        <a
          href="#reservar"
          class="inline-flex items-center gap-1.5 bg-gold-500 hover:bg-gold-400 text-charcoal-950 font-bold text-xs sm:text-sm px-3.5 py-2 rounded-xl transition shadow-sm"
        >
          Reservar mesa
        </a>
      </div>
    </div>
  </header>

  <!-- Hero: Impacto en 3 segundos -->
  <section id="inicio" class="relative overflow-hidden bg-charcoal-900 text-bone-50">
    <div
      class="absolute inset-0 bg-cover bg-center opacity-30"
      style="background-image: url('https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1600&q=80');"
      aria-hidden="true"
    ></div>
    <div class="absolute inset-0 bg-gradient-to-b from-charcoal-950/90 via-charcoal-900/80 to-charcoal-900 ember-grid" aria-hidden="true"></div>

    <div class="relative max-w-6xl mx-auto px-4 pt-10 pb-12 sm:pt-14 sm:pb-16">
      <div class="max-w-2xl">
        <div class="flex flex-wrap items-center gap-2 mb-5">
          <span class="inline-flex items-center gap-2 bg-gold-500/15 border border-gold-500/35 rounded-full px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-gold-300">
            <span class="w-2 h-2 rounded-full bg-gold-400 pulse-soft"></span>
            Carta QR interactiva · Cocina 13:00–15:30 y 20:00–22:30
          </span>
          <span id="tableNumberBadge" class="hidden inline-flex items-center gap-1.5 bg-white/15 border border-white/25 rounded-full px-3 py-1.5 text-xs font-bold text-white"></span>
        </div>

        <h1 class="font-editorial text-4xl sm:text-6xl font-bold leading-[1.06] tracking-tight text-white mb-4">
          Brasa de encina y <span class="italic text-gold-400">pesca del día</span> en La Lonja
        </h1>

        <p class="text-bone-200/85 text-base sm:text-lg leading-relaxed mb-7">
          Consulta nuestra carta digital al instante con filtros de alérgenos y opciones vegetarianas o sin gluten, genera el código QR para tus mesas y reserva en segundos.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
          <a
            href="#carta"
            class="inline-flex items-center justify-center gap-2 bg-gold-500 hover:bg-gold-400 text-charcoal-950 font-bold text-base px-6 py-3.5 rounded-xl transition shadow-lg shadow-gold-500/20"
          >
            Explorar carta digital
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </a>
          <a
            href="#reservar"
            class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold text-base px-6 py-3.5 rounded-xl transition"
          >
            Reservar mesa ahora
          </a>
          <button
            type="button"
            id="btnOpenQrHero"
            class="inline-flex items-center justify-center gap-2 bg-charcoal-800 hover:bg-charcoal-700 border border-gold-500/40 text-gold-300 font-semibold text-sm px-5 py-3.5 rounded-xl transition"
          >
            📱 Generar QR de mesa
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- CARTA DIGITAL ULTRA RÁPIDA -->
  <main class="max-w-6xl mx-auto px-4 py-10 sm:py-14 space-y-16">

    <!-- Aviso dinámico si MySQL aún no está importado -->
    <div id="dbFallbackBanner" class="hidden rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div class="text-sm">
          <p class="font-bold">Modo demostración sin MySQL activo</p>
          <p class="text-amber-800 mt-0.5">
            La base de datos <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">demo_restaurante</code> aún no se ha importado. Puedes filtrar la carta, generar el QR y reservar mesa en memoria. Importa <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono text-xs">database/schema.sql</code> para persistencia real.
          </p>
        </div>
      </div>
    </div>

    <section id="carta">
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-2.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-gold-600">Carta Digital QR</span>
            <span id="dbStatusBadge" class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-bone-100 text-charcoal-700 border border-bone-200">
              <span class="w-1.5 h-1.5 rounded-full bg-gold-500"></span> Conectando...
            </span>
          </div>
          <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-charcoal-900 mt-1">
            Nuestra carta de temporada
          </h2>
        </div>

        <button
          type="button"
          id="btnOpenQrMenu"
          class="inline-flex items-center gap-2 bg-charcoal-900 hover:bg-charcoal-800 text-gold-300 font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition self-start md:self-auto"
        >
          📱 Mostrar / Imprimir QR de esta carta
        </button>
      </div>

      <!-- Barra de pestañas de categorías + Filtros de alérgenos -->
      <div class="bg-white rounded-3xl border border-bone-200 p-4 sm:p-5 shadow-xs mb-6 space-y-4">
        <!-- Pestañas categorías -->
        <div id="categoryTabs" class="flex gap-2 overflow-x-auto no-scrollbar pb-1" role="tablist" aria-label="Categorías de la carta">
          <button type="button" data-cat="all" class="cat-tab shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-charcoal-900 text-gold-300 transition">
            Toda la carta
          </button>
        </div>

        <!-- Buscador + Filtros dietéticos y exclusión de alérgenos -->
        <div class="pt-3 border-t border-bone-100 space-y-3">
          <div class="grid sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-5 relative">
              <svg class="w-4 h-4 text-charcoal-700/60 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
              </svg>
              <input
                type="search"
                id="dishSearch"
                placeholder="Buscar plato o ingrediente (ej. pulpo, lubina, gató...)"
                class="w-full rounded-xl bg-bone-50 border border-bone-200 pl-10 pr-3.5 py-2 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-gold-500"
              />
            </div>

            <!-- Toggles principales -->
            <div class="sm:col-span-7 flex flex-wrap items-center gap-2">
              <button type="button" id="toggleVegetariano" class="diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-emerald-500 transition">
                🌿 Solo Vegetariano
              </button>
              <button type="button" id="toggleSinGluten" class="diet-toggle inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-xl border border-bone-200 bg-bone-50 text-charcoal-900 hover:border-gold-500 transition">
                🌾 Apto Sin Gluten
              </button>
              <button type="button" id="btnResetFilters" class="hidden text-xs font-bold text-gold-600 hover:underline px-2 py-1">
                Limpiar filtros
              </button>
            </div>
          </div>

          <!-- Exclusión rápida de alérgenos -->
          <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="font-bold text-charcoal-700/70 mr-1">Ocultar alérgenos:</span>
            <button type="button" data-alergeno="lacteos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🥛 Sin Lácteos</button>
            <button type="button" data-alergeno="frutos_secos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🥜 Sin Frutos Secos</button>
            <button type="button" data-alergeno="huevos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🥚 Sin Huevo</button>
            <button type="button" data-alergeno="pescado" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🐟 Sin Pescado</button>
            <button type="button" data-alergeno="moluscos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🐙 Sin Moluscos</button>
            <button type="button" data-alergeno="crustaceos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🦐 Sin Crustáceos</button>
            <button type="button" data-alergeno="sulfitos" class="alergeno-btn px-2.5 py-1 rounded-full border border-bone-200 bg-bone-50 text-charcoal-700 font-semibold hover:border-charcoal-900 transition">🍷 Sin Sulfitos</button>
          </div>
        </div>
      </div>

      <!-- Contador de platos -->
      <div class="flex items-center justify-between text-xs text-charcoal-700/75 mb-4 px-1">
        <p id="dishesCounter">Cargando carta...</p>
        <p>IVA incluido · Pan de masa madre y alioli opcional (2,50€)</p>
      </div>

      <!-- Contenedor de platos -->
      <div id="dishesContainer" class="space-y-8" aria-live="polite">
        <div class="grid md:grid-cols-2 gap-4">
          <div class="h-32 rounded-2xl bg-bone-100 animate-pulse"></div>
          <div class="h-32 rounded-2xl bg-bone-100 animate-pulse"></div>
        </div>
      </div>
    </section>

    <!-- RESERVA RÁPIDA DE MESA -->
    <section id="reservar" class="bg-charcoal-900 text-bone-50 rounded-3xl p-6 sm:p-10 shadow-xl border border-gold-500/25">
      <div class="grid lg:grid-cols-12 gap-8 items-start">

        <!-- Formulario reserva -->
        <div class="lg:col-span-7">
          <span class="text-xs font-bold uppercase tracking-[0.2em] text-gold-400">Reserva online inmediata</span>
          <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-white mt-1">Reserva tu mesa en Brasa &amp; Mar</h2>
          <p class="text-sm text-bone-200/75 mt-1 mb-6">Selecciona fecha, comensales, zona interior o terraza y confirma tu turno al instante.</p>

          <form id="reservationForm" class="space-y-5">
            <!-- 1. Fecha -->
            <div>
              <div class="flex items-center justify-between mb-2">
                <label for="resDatePicker" class="text-xs font-bold uppercase tracking-wider text-gold-300">1. Fecha</label>
                <input
                  type="date"
                  id="resDatePicker"
                  class="text-xs font-semibold bg-charcoal-800 border border-white/15 text-white rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-gold-500 cursor-pointer"
                  style="color-scheme: dark;"
                />
              </div>
              <div id="resDateStrip" class="flex gap-2 overflow-x-auto no-scrollbar pb-1"></div>
            </div>

            <!-- 2. Comensales y Zona -->
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2">2. Comensales</p>
                <div class="grid grid-cols-6 gap-1.5" id="guestsButtons">
                  <button type="button" data-guests="2" class="guest-btn py-2 rounded-xl text-sm font-bold bg-gold-500 text-charcoal-950 transition">2</button>
                  <button type="button" data-guests="3" class="guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">3</button>
                  <button type="button" data-guests="4" class="guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">4</button>
                  <button type="button" data-guests="5" class="guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">5</button>
                  <button type="button" data-guests="6" class="guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">6</button>
                  <button type="button" data-guests="8" class="guest-btn py-2 rounded-xl text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">8</button>
                </div>
              </div>

              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2">3. Zona preferida</p>
                <div class="grid grid-cols-2 gap-2">
                  <button type="button" data-zona="terraza" class="zona-btn py-2 px-3 rounded-xl text-xs sm:text-sm font-bold bg-gold-500 text-charcoal-950 transition">
                    🌴 Terraza
                  </button>
                  <button type="button" data-zona="interior" class="zona-btn py-2 px-3 rounded-xl text-xs sm:text-sm font-bold bg-charcoal-800 border border-white/10 text-bone-100 hover:border-gold-500 transition">
                    🕯️ Interior
                  </button>
                </div>
              </div>
            </div>

            <!-- 3. Turno / Hora -->
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-gold-300 mb-2">4. Elige turno (Comida o Cena)</p>
              <div id="turnosGrid" class="space-y-3">
                <!-- Generado dinámicamente con ocupación -->
              </div>
            </div>

            <!-- 4. Datos cliente -->
            <div class="grid sm:grid-cols-2 gap-3 pt-2 border-t border-white/10">
              <div>
                <label for="resNombre" class="block text-xs font-bold text-bone-200 mb-1">Nombre completo *</label>
                <input type="text" id="resNombre" required minlength="2" placeholder="Ej. Pere Bauzà" class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-gold-500" />
              </div>
              <div>
                <label for="resTelefono" class="block text-xs font-bold text-bone-200 mb-1">Teléfono / WhatsApp *</label>
                <input type="tel" id="resTelefono" required minlength="6" placeholder="Ej. 612 889 301" class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-gold-500" />
              </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-3">
              <div>
                <label for="resEmail" class="block text-xs font-bold text-bone-200 mb-1">Email (opcional)</label>
                <input type="email" id="resEmail" placeholder="cliente@email.com" class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-gold-500" />
              </div>
              <div>
                <label for="resNotas" class="block text-xs font-bold text-bone-200 mb-1">Alergias o petición especial</label>
                <input type="text" id="resNotas" placeholder="Ej. 1 celíaco, trona, cumpleaños..." class="w-full rounded-xl bg-charcoal-800 border border-white/15 px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-gold-500" />
              </div>
            </div>

            <div id="resError" class="hidden rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-200 text-xs font-semibold p-3"></div>

            <button
              type="submit"
              id="btnSubmitRes"
              class="w-full bg-gold-500 hover:bg-gold-400 disabled:opacity-60 text-charcoal-950 font-extrabold py-3.5 rounded-xl transition shadow-lg shadow-gold-500/20 text-sm sm:text-base"
            >
              Confirmar reserva de mesa
            </button>
          </form>

          <!-- Confirmación de reserva lista para WhatsApp -->
          <div id="resSuccessBox" class="hidden bg-charcoal-800 border border-gold-500/40 rounded-2xl p-6 text-center space-y-4 animate-fade-soft">
            <div class="w-14 h-14 rounded-full bg-gold-500/20 text-gold-400 flex items-center justify-center mx-auto">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-gold-400">¡Mesa reservada!</span>
              <h3 class="font-editorial text-3xl font-bold text-white mt-1">Te esperamos en Brasa &amp; Mar</h3>
              <p class="text-xs text-bone-200/80 mt-1">Código: <strong id="confirmResCode" class="font-mono text-sm text-gold-300 bg-charcoal-950 px-2.5 py-0.5 rounded"></strong></p>
            </div>
            <div id="confirmResDetails" class="text-left bg-charcoal-900/90 border border-white/10 rounded-xl p-4 text-sm space-y-1.5"></div>
            <div class="flex flex-col sm:flex-row gap-2.5">
              <a id="btnResWhatsapp" href="#" target="_blank" rel="noopener noreferrer" class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm py-3 px-4 rounded-xl transition">
                Compartir reserva por WhatsApp
              </a>
              <button type="button" id="btnNewRes" class="flex-1 bg-white/10 hover:bg-white/15 text-white font-bold text-sm py-3 px-4 rounded-xl transition">
                Hacer otra reserva
              </button>
            </div>
          </div>
        </div>

        <!-- Columna derecha: Últimas reservas en vivo -->
        <div class="lg:col-span-5 bg-charcoal-800/80 border border-white/10 rounded-2xl overflow-hidden">
          <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between gap-2">
            <div>
              <h3 class="font-editorial text-xl font-bold text-white">Libro de reservas en vivo</h3>
              <p class="text-xs text-bone-200/70">Actualizado al instante desde MySQL</p>
            </div>
            <button type="button" id="btnRefreshRes" class="text-xs font-bold bg-white/10 hover:bg-white/15 text-gold-300 px-3 py-1.5 rounded-lg transition">
              Actualizar
            </button>
          </div>
          <div id="recentResList" class="divide-y divide-white/5 max-h-[460px] overflow-y-auto">
            <p class="p-5 text-sm text-bone-200/60">Cargando reservas...</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Ubicación y Horarios -->
    <section id="ubicacion" class="bg-white border border-bone-200 rounded-3xl p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
      <div>
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-gold-600">La Lonja · Palma de Mallorca</span>
        <h2 class="font-editorial text-3xl font-bold text-charcoal-900 mt-1">Brasa &amp; Mar Palma</h2>
        <p class="text-sm text-charcoal-700 mt-1">Plaça de la Drassana, 11 · 07012 Palma de Mallorca · Tel. 971 00 00 05</p>
      </div>
      <div class="flex flex-wrap gap-3 text-xs font-semibold text-charcoal-900">
        <span class="bg-bone-100 border border-bone-200 px-3.5 py-2 rounded-xl">🍽️ Comidas: 13:00 – 15:30</span>
        <span class="bg-bone-100 border border-bone-200 px-3.5 py-2 rounded-xl">🌙 Cenas: 20:00 – 22:30</span>
        <span class="bg-bone-100 border border-bone-200 px-3.5 py-2 rounded-xl">🌴 Terraza climatizada</span>
      </div>
    </section>
  </main>

  <!-- Pie de página Sello ProDigital Mallorca -->
  <footer class="bg-charcoal-950 text-bone-200/80 border-t border-gold-500/20 mt-8">
    <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
      <div>
        <p class="font-semibold text-white">
          Demo interactiva desarrollada por <span class="text-gold-400">ProDigital Mallorca</span> — ¿Quieres este sistema para tu negocio?
        </p>
        <p class="text-xs text-bone-200/60 mt-1">
          Cartas digitales QR sin comisiones, gestión de alérgenos y motor de reservas propio para restaurantes en Mallorca.
        </p>
      </div>
      <a
        href="https://wa.me/34600000000?text=Hola%20ProDigital%20Mallorca%2C%20quiero%20una%20carta%20digital%20QR%20y%20reservas%20como%20Brasa%20%26%20Mar%20Palma."
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-2 bg-gold-500 hover:bg-gold-400 text-charcoal-950 font-bold px-4 py-2.5 rounded-xl transition shrink-0"
      >
        Solicitar presupuesto por WhatsApp
      </a>
    </div>
  </footer>

  <!-- Modal Generador Visual del Código QR de la Carta (Listo para Mesa e Impresión) -->
  <div id="qrModalOverlay" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal-950/80 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="qrModalTitle">
    <div class="bg-bone-50 w-full max-w-md rounded-3xl shadow-2xl overflow-hidden animate-fade-soft border border-gold-500/40">
      <div class="bg-charcoal-900 text-white px-5 py-4 flex items-center justify-between">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-gold-400">Display QR para mesas</p>
          <h3 id="qrModalTitle" class="font-editorial text-xl font-bold">Código QR de la Carta</h3>
        </div>
        <button type="button" id="btnCloseQrModal" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition" aria-label="Cerrar QR">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <div class="p-5 space-y-4">
        <!-- Personalizar mesa -->
        <div class="flex items-center gap-2">
          <label for="qrMesaInput" class="text-xs font-bold text-charcoal-700 shrink-0">Etiqueta mesa:</label>
          <input
            type="text"
            id="qrMesaInput"
            placeholder="Ej. Mesa 4 · Terraza"
            class="flex-1 rounded-xl bg-white border border-bone-200 px-3 py-2 text-xs font-semibold text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-gold-500"
          />
        </div>

        <!-- Tarjeta imprimible de mesa -->
        <div id="qrPrintCard" class="bg-white rounded-2xl border-2 border-gold-500/50 p-6 text-center shadow-sm">
          <p class="font-editorial text-2xl font-bold text-charcoal-900 leading-none">Brasa &amp; Mar Palma</p>
          <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-gold-600 mt-1">La Lonja · Carta Digital</p>

          <div class="my-4 flex items-center justify-center">
            <div class="p-3 bg-white rounded-2xl border border-bone-200 inline-flex items-center justify-center">
              <canvas id="qrCanvas" width="200" height="200" class="block"></canvas>
              <img id="qrFallbackImg" src="" alt="Código QR de la carta" class="hidden w-[200px] h-[200px]" />
            </div>
          </div>

          <p id="qrCardMesaLabel" class="text-xs font-extrabold uppercase tracking-wider text-charcoal-900 bg-bone-100 inline-block px-3 py-1 rounded-full mb-2">Escanea para ver la carta</p>
          <p class="text-[11px] text-charcoal-700/75">Alérgenos en vivo · Opciones sin gluten y vegetarianas</p>
          <p id="qrUrlPreview" class="text-[10px] font-mono text-charcoal-700/60 mt-2 break-all"></p>
        </div>

        <div class="flex gap-2.5">
          <button type="button" id="btnPrintQr" class="flex-1 bg-charcoal-900 hover:bg-charcoal-800 text-gold-300 font-bold text-xs sm:text-sm py-3 rounded-xl transition">
            🖨️ Imprimir display mesa
          </button>
          <button type="button" id="btnDownloadQr" class="flex-1 bg-gold-500 hover:bg-gold-400 text-charcoal-950 font-bold text-xs sm:text-sm py-3 rounded-xl transition">
            ⬇️ Descargar PNG
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Lógica principal ES6+ (ruta relativa) -->
  <script src="assets/js/app.js"></script>
</body>
</html>
