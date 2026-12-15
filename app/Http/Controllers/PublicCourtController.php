<?php

namespace App\Http\Controllers;

use App\Models\CourtBooking;
use App\Models\Customer;
use App\Models\Module;
use App\Models\SportsCourt;
use App\Models\Tenant;
use App\Services\Calendar\CalendarService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicCourtController extends Controller
{
    public function show(Tenant $tenant): View
    {
        if (! $this->isAvailable($tenant)) {
            return view('public.booking-unavailable', ['tenant' => $tenant]);
        }

        $courts = SportsCourt::where('is_active', true)
            ->orderBy('sport_type')
            ->orderBy('name')
            ->get();

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            "Hola {$tenant->name}, me gustaría consultar disponibilidad para reservar una pista."
        );

        return view('public.pistas', [
            'tenant' => $tenant,
            'courts' => $courts,
            'sportTypes' => SportsCourt::SPORT_TYPES,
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
            'court_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(21)->format('Y-m-d')],
        ]);

        $court = SportsCourt::where('is_active', true)->find($validated['court_id']);
        if (! $court) {
            return response()->json(['message' => 'Pista no disponible en este complejo.'], 422);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));

        return response()->json([
            'date' => $validated['date'],
            'hourly_rate' => (float) $court->hourly_rate,
            'slots' => $this->computeAvailableSlots($court, $date),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $this->isAvailable($tenant)) {
            abort(403, 'Las reservas de pistas no están activas para este negocio.');
        }

        $validated = $request->validate([
            'court_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(21)->format('Y-m-d')],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
        ], [
            'court_id.required' => 'Selecciona una pista.',
            'date.required' => 'Selecciona una fecha.',
            'start_time.required' => 'Selecciona una franja disponible.',
            'customer_name.required' => 'Indica el nombre del titular de la reserva.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
        ]);

        $court = SportsCourt::where('is_active', true)->find($validated['court_id']);
        if (! $court) {
            return back()
                ->withInput()
                ->withErrors(['court_id' => 'La pista seleccionada no pertenece a este complejo.']);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        $availableSlots = $this->computeAvailableSlots($court, $date);

        if (! in_array($validated['start_time'], $availableSlots, true)) {
            return back()
                ->withInput()
                ->withErrors(['start_time' => 'Esa franja ya está ocupada. Selecciona otra hora.']);
        }

        $startTime = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['start_time'], config('app.timezone'));
        $endTime = $startTime->copy()->addHour();

        try {
            $booking = DB::transaction(function () use ($validated, $court, $startTime, $endTime): CourtBooking {
                $email = ! empty($validated['customer_email']) ? trim((string) $validated['customer_email']) : null;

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

                return CourtBooking::create([
                    'court_id' => $court->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $validated['date'],
                    'start_time' => $startTime->format('H:i:s'),
                    'end_time' => $endTime->format('H:i:s'),
                    'total_price' => $court->hourly_rate,
                    'status' => CourtBooking::STATUS_CONFIRMED,
                ]);
            });
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['start_time' => 'Esa pista acaba de ser reservada en ese horario.']);
            }

            throw $e;
        }

        return redirect()->route('public.pistas.confirmation', [
            'tenant' => $tenant->slug,
            'bookingCode' => $booking->booking_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $bookingCode, CalendarService $calendarService): View
    {
        $booking = CourtBooking::with(['court', 'customer'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $event = $calendarService->eventFromCourtBooking($tenant, $booking);

        $whatsappMessage = implode("\n", array_filter([
            "Hola {$tenant->name}, confirmo mi reserva de pista:",
            "- Código: {$booking->booking_code}",
            "- Pista: {$booking->court->name}",
            '- Fecha: '.$booking->date->format('d/m/Y'),
            '- Horario: '.substr((string) $booking->start_time, 0, 5).' - '.substr((string) $booking->end_time, 0, 5),
            '- Importe: '.number_format((float) $booking->total_price, 2, ',', '.').' €',
            "- Titular: {$booking->customer->name} ({$booking->customer->phone})",
        ]));

        return view('public.pistas-confirmation', [
            'tenant' => $tenant,
            'booking' => $booking,
            'googleCalendarUrl' => $calendarService->buildGoogleCalendarUrl($event),
            'icsDownloadUrl' => route('calendar.event.download', [
                'tenant' => $tenant->slug,
                'module' => Module::KEY_PISTAS,
                'bookingCode' => $booking->booking_code,
            ]),
            'whatsappConfirmUrl' => $tenant->whatsappUrl($whatsappMessage),
        ]);
    }

    protected function isAvailable(Tenant $tenant): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule(Module::KEY_PISTAS);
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

        for ($i = 0; $i < 12; $i++) {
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
    protected function computeAvailableSlots(SportsCourt $court, Carbon $date): array
    {
        $existing = CourtBooking::query()
            ->where('court_id', $court->getKey())
            ->whereDate('date', $date->format('Y-m-d'))
            ->get(['start_time', 'end_time', 'status']);

        $takenStartTimes = $existing
            ->pluck('start_time')
            ->map(fn ($t) => substr((string) $t, 0, 5))
            ->all();

        $activeIntervals = $existing
            ->filter(fn ($b) => $b->status !== CourtBooking::STATUS_CANCELLED)
            ->map(fn ($b): array => [
                'start' => Carbon::parse($date->format('Y-m-d').' '.$b->start_time, config('app.timezone')),
                'end' => Carbon::parse($date->format('Y-m-d').' '.$b->end_time, config('app.timezone')),
            ]);

        $now = now(config('app.timezone'))->addMinutes(15);
        $slots = [];

        for ($hour = 8; $hour <= 21; $hour++) {
            $label = sprintf('%02d:00', $hour);
            $slotStart = Carbon::parse($date->format('Y-m-d').' '.$label, config('app.timezone'));
            $slotEnd = $slotStart->copy()->addHour();

            $isPast = $date->isToday() && $slotStart->lt($now);
            $isTaken = in_array($label, $takenStartTimes, true);
            $overlaps = $activeIntervals->contains(fn (array $i): bool => $slotStart->lt($i['end']) && $slotEnd->gt($i['start']));

            if (! $isPast && ! $isTaken && ! $overlaps) {
                $slots[] = $label;
            }
        }

        return $slots;
    }
}
