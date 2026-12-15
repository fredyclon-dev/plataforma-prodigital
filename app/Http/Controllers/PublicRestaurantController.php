<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Module;
use App\Models\RestaurantCategory;
use App\Models\RestaurantDish;
use App\Models\RestaurantReservation;
use App\Models\RestaurantTable;
use App\Models\Tenant;
use App\Services\Calendar\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicRestaurantController extends Controller
{
    /** @var array<int, string> */
    private const SERVICE_SLOTS = [
        '13:00', '13:30', '14:00', '14:30', '15:00',
        '20:00', '20:30', '21:00', '21:30', '22:00',
    ];

    public function show(Tenant $tenant): View
    {
        if (! $this->isAvailable($tenant)) {
            return view('public.booking-unavailable', ['tenant' => $tenant]);
        }

        $categories = RestaurantCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['dishes' => fn ($q) => $q->where('is_available', true)->orderBy('name')])
            ->get();

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            sprintf('Hola %s, quiero consultar disponibilidad o información sobre la carta y reservas.', $tenant->name)
        );

        return view('public.restaurante', [
            'tenant' => $tenant,
            'categories' => $categories,
            'allergens' => RestaurantDish::ALLERGENS,
            'zonePreferences' => RestaurantReservation::ZONE_PREFERENCES,
            'dates' => $this->buildAvailableDates(),
            'galleryImages' => $galleryImages,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function slots(Request $request, Tenant $tenant): JsonResponse
    {
        if (! $this->isAvailable($tenant)) {
            return response()->json(['slots' => []], 403);
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
            'party_size' => ['required', 'integer', 'min:1', 'max:16'],
            'zone_preference' => ['required', 'in:interior,terraza,indiferente'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));

        return response()->json([
            'date' => $validated['date'],
            'slots' => $this->computeAvailableSlots($date, (int) $validated['party_size'], $validated['zone_preference']),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $this->isAvailable($tenant)) {
            abort(403, 'Las reservas de restaurante no están activas para este negocio.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
            'time_slot' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'party_size' => ['required', 'integer', 'min:1', 'max:16'],
            'zone_preference' => ['required', 'in:interior,terraza,indiferente'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Selecciona una fecha.',
            'time_slot.required' => 'Selecciona una hora de turno.',
            'party_size.required' => 'Indica el número de comensales.',
            'customer_name.required' => 'Indica el nombre de la reserva.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        $availableSlots = $this->computeAvailableSlots($date, (int) $validated['party_size'], $validated['zone_preference']);

        if (! in_array($validated['time_slot'], $availableSlots, true)) {
            return back()
                ->withInput()
                ->withErrors(['time_slot' => 'No queda disponibilidad para ese turno y número de comensales. Elige otra hora.']);
        }

        $reservation = DB::transaction(function () use ($validated): RestaurantReservation {
            $email = ! empty($validated['customer_email']) ? trim((string) $validated['customer_email']) : null;
            $notes = ! empty($validated['notes']) ? trim((string) $validated['notes']) : null;

            $customer = Customer::firstOrCreate(
                ['phone' => trim($validated['customer_phone'])],
                [
                    'name' => trim($validated['customer_name']),
                    'email' => $email,
                ]
            );

            if ($customer->name !== trim($validated['customer_name'])) {
                $customer->update([
                    'name' => trim($validated['customer_name']),
                    'email' => $email ?? $customer->email,
                ]);
            }

            $assignedTable = $this->findBestAvailableTable(
                $validated['date'],
                $validated['time_slot'].':00',
                (int) $validated['party_size'],
                $validated['zone_preference']
            );

            return RestaurantReservation::create([
                'table_id' => $assignedTable?->getKey(),
                'customer_id' => $customer->getKey(),
                'date' => $validated['date'],
                'time_slot' => $validated['time_slot'].':00',
                'party_size' => (int) $validated['party_size'],
                'zone_preference' => $validated['zone_preference'],
                'status' => RestaurantReservation::STATUS_CONFIRMED,
                'notes' => $notes,
            ]);
        });

        return redirect()->route('public.restaurante.confirmation', [
            'tenant' => $tenant->slug,
            'bookingCode' => $reservation->booking_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $bookingCode, CalendarService $calendarService): View
    {
        $reservation = RestaurantReservation::with(['table', 'customer'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $event = $calendarService->eventFromRestaurantReservation($tenant, $reservation);

        $zoneLabel = RestaurantReservation::ZONE_PREFERENCES[$reservation->zone_preference] ?? $reservation->zone_preference;

        $whatsappMessage = sprintf(
            "Confirmación de reserva en %s\nFecha: %s · %s h\nComensales: %d personas (%s)%s\nTitular: %s\nCódigo: %s%s%s",
            $tenant->name,
            $reservation->date->format('d/m/Y'),
            substr((string) $reservation->time_slot, 0, 5),
            $reservation->party_size,
            $zoneLabel,
            $reservation->table ? "\nMesa asignada: ".$reservation->table->name : '',
            $reservation->customer->name,
            $reservation->booking_code,
            $reservation->notes ? "\nNotas/Alergias: ".$reservation->notes : '',
            $tenant->address ? "\nDirección: ".$tenant->address : ''
        );

        return view('public.restaurante-confirmation', [
            'tenant' => $tenant,
            'reservation' => $reservation,
            'googleCalendarUrl' => $calendarService->buildGoogleCalendarUrl($event),
            'whatsappConfirmUrl' => $tenant->whatsappUrl($whatsappMessage),
            'icsDownloadUrl' => route('calendar.event.download', [
                'tenant' => $tenant->slug,
                'module' => Module::KEY_RESTAURANTE,
                'bookingCode' => $reservation->booking_code,
            ]),
        ]);
    }

    protected function isAvailable(Tenant $tenant): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule(Module::KEY_RESTAURANTE);
    }

    /**
     * @return array<int, array{value: string, day_name: string, day_num: string, month: string}>
     */
    protected function buildAvailableDates(): array
    {
        $days = [];
        $cursor = now(config('app.timezone'))->startOfDay();
        $dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $monthNames = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        for ($i = 0; $i < 14; $i++) {
            $days[] = [
                'value' => $cursor->format('Y-m-d'),
                'day_name' => $dayNames[(int) $cursor->dayOfWeek],
                'day_num' => $cursor->format('d'),
                'month' => $monthNames[(int) $cursor->month],
            ];
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * @return array<int, string>
     */
    protected function computeAvailableSlots(Carbon $date, int $partySize, string $zonePreference): array
    {
        $now = now(config('app.timezone'))->addMinutes(30);
        $hasTablesConfigured = RestaurantTable::where('is_active', true)->exists();
        $slots = [];

        foreach (self::SERVICE_SLOTS as $slot) {
            $slotCarbon = Carbon::parse($date->format('Y-m-d').' '.$slot, config('app.timezone'));
            if ($date->isToday() && $slotCarbon->lt($now)) {
                continue;
            }

            if (! $hasTablesConfigured) {
                $slots[] = $slot;

                continue;
            }

            if ($this->findBestAvailableTable($date->format('Y-m-d'), $slot.':00', $partySize, $zonePreference) !== null) {
                $slots[] = $slot;
            }
        }

        return $slots;
    }

    protected function findBestAvailableTable(
        string $date,
        string $timeSlot,
        int $partySize,
        string $zonePreference
    ): ?RestaurantTable {
        $occupiedTableIds = RestaurantReservation::query()
            ->whereDate('date', $date)
            ->where('time_slot', $timeSlot)
            ->whereNotNull('table_id')
            ->where('status', '!=', RestaurantReservation::STATUS_CANCELLED)
            ->pluck('table_id')
            ->all();

        $query = RestaurantTable::query()
            ->where('is_active', true)
            ->where('capacity', '>=', $partySize)
            ->when(count($occupiedTableIds) > 0, fn ($q) => $q->whereNotIn('id', $occupiedTableIds))
            ->when(
                $zonePreference !== RestaurantReservation::ZONE_INDIFERENTE,
                fn ($q) => $q->where('zone', $zonePreference)
            )
            ->orderBy('capacity');

        return $query->first();
    }
}
