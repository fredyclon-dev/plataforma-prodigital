@props([
    'images' => [],
    'altPrefix' => 'Imagen de galería',
    'gridClass' => 'grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4',
    'figureClass' => 'rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 aspect-square',
])

<div data-gallery-lightbox-root>
    <div class="{{ $gridClass }}">
        @foreach ($images as $idx => $imagePath)
            @php
                $imageUrl = asset('storage/' . $imagePath);
                $altText = $altPrefix . ' (' . ($idx + 1) . ')';
            @endphp
            <figure class="{{ $figureClass }} group">
                <a
                    href="{{ $imageUrl }}"
                    data-lightbox-trigger
                    data-lightbox-index="{{ $idx }}"
                    aria-label="Ampliar {{ $altText }}"
                    class="block w-full h-full focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-white/80 cursor-zoom-in"
                >
                    <img
                        src="{{ $imageUrl }}"
                        alt="{{ $altText }}"
                        loading="lazy"
                        class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                    >
                </a>
            </figure>
        @endforeach
    </div>

    <div
        data-gallery-lightbox
        role="dialog"
        aria-modal="true"
        aria-label="Visor de galería de imágenes"
        hidden
        class="hidden fixed inset-0 z-50 items-center justify-center bg-black/90 backdrop-blur-sm p-4 sm:p-8"
    >
        <button
            type="button"
            data-lightbox-close
            aria-label="Cerrar visor de galería"
            class="absolute top-4 right-4 z-10 inline-flex items-center justify-center w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
        >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>

        <button
            type="button"
            data-lightbox-prev
            aria-label="Imagen anterior"
            class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 z-10 inline-flex items-center justify-center w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
        >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="15 18 9 12 15 6" />
            </svg>
        </button>

        <div data-lightbox-backdrop class="w-full h-full flex flex-col items-center justify-center px-12 sm:px-20">
            <img
                data-lightbox-image
                src=""
                alt=""
                class="max-h-[78vh] max-w-full rounded-xl object-contain shadow-2xl border border-white/10"
            >
            <div class="mt-4 flex items-center gap-3 text-xs sm:text-sm text-white/85">
                <span data-lightbox-caption></span>
                <span aria-hidden="true" class="opacity-50">·</span>
                <span data-lightbox-counter class="font-semibold text-white"></span>
            </div>
        </div>

        <button
            type="button"
            data-lightbox-next
            aria-label="Imagen siguiente"
            class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 z-10 inline-flex items-center justify-center w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
        >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="9 18 15 12 9 6" />
            </svg>
        </button>
    </div>
</div>
