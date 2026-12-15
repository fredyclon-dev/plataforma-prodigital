<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Tenant;
use App\Services\Calendar\CalendarService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function show(Tenant $tenant): View
    {
        if (! $this->isBookingAvailable($tenant)) {
            return view('public.booking-unavailable', [
                'tenant' => $tenant,
            ]);
        }

        $services = BarberService::where('is_active', true)
            ->orderBy('price')
            ->get();

        $barbers = Barber::where('is_active', true)
            ->orderBy('name')
            ->get();

        $dates = $this->buildAvailableDates();

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            sprintf('Hola %s, quiero consultar disponibilidad para reservar cita.', $tenant->name)
        );

        return view('public.booking', [
            'tenant' => $tenant,
            'services' => $services,
            'barbers' => $barbers,
            'dates' => $dates,
            'galleryImages' => $galleryImages,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function slots(Request $request, Tenant $tenant): JsonResponse
    {
        if (! $this->isBookingAvailable($tenant)) {
            return response()->json(['slots' => []], 403);
        }

        $validated = $request->validate([
            'barber_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
        ]);

        $barber = Barber::where('is_active', true)->find($validated['barber_id']);
        $service = BarberService::where('is_active', true)->find($validated['service_id']);

        if (! $barber || ! $service) {
            return response()->json(['message' => 'Servicio o profesional no disponible en este negocio.'], 422);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        if ($date->isSunday()) {
            return response()->json(['slots' => []]);
        }

        $slots = $this->computeAvailableSlots($barber, $service, $date);

        return response()->json([
            'date' => $validated['date'],
            'duration_minutes' => $service->duration_minutes,
            'slots' => $slots,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $this->isBookingAvailable($tenant)) {
            abort(403, 'Las reservas no están disponibles actualmente para este negocio.');
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'barber_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'service_id.required' => 'Selecciona un servicio.',
            'barber_id.required' => 'Selecciona un profesional.',
            'date.required' => 'Selecciona una fecha.',
            'start_time.required' => 'Selecciona una hora disponible.',
            'customer_name.required' => 'Indica tu nombre completo.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
        ]);

        // Strict tenant-scoped lookups: cross-tenant IDs fail automatically via BelongsToTenant Global Scope.
        $service = BarberService::where('is_active', true)->find($validated['service_id']);
        $barber = Barber::where('is_active', true)->find($validated['barber_id']);

        if (! $service || ! $barber) {
            return back()
                ->withInput()
                ->withErrors(['service_id' => 'El servicio o profesional seleccionado no pertenece a este negocio.']);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        $availableSlots = $this->computeAvailableSlots($barber, $service, $date);

        if (! in_array($validated['start_time'], $availableSlots, true)) {
            return back()
                ->withInput()
                ->withErrors(['start_time' => 'La franja seleccionada ya no está disponible. Elige otra hora.']);
        }

        $startTime = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['start_time'], config('app.timezone'));
        $endTime = $startTime->copy()->addMinutes($service->duration_minutes);

        try {
            $appointment = DB::transaction(function () use ($validated, $barber, $service, $startTime, $endTime): Appointment {
                $email = ! empty($validated['customer_email']) ? trim((string) $validated['customer_email']) : null;
                $notes = ! empty($validated['notes']) ? trim((string) $validated['notes']) : null;

                $customer = Customer::firstOrCreate(
                    ['phone' => trim($validated['customer_phone'])],
                    [
                        'name' => trim($validated['customer_name']),
                        'email' => $email,
                        'notes' => $notes,
                    ]
                );

                if ($customer->name !== trim($validated['customer_name'])) {
                    $customer->update([
                        'name' => trim($validated['customer_name']),
                        'email' => $email ?? $customer->email,
                    ]);
                }

                return Appointment::create([
                    'barber_id' => $barber->getKey(),
                    'service_id' => $service->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $validated['date'],
                    'start_time' => $startTime->format('H:i:s'),
                    'end_time' => $endTime->format('H:i:s'),
                    'status' => Appointment::STATUS_CONFIRMED,
                ]);
            });
        } catch (QueryException $e) {
            // Unique slot index violation (appointments_unique_slot)
            if ((string) $e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['start_time' => 'Esa hora acaba de ser reservada por otro cliente. Selecciona otra franja.']);
            }

            throw $e;
        }

        return redirect()->route('public.booking.confirmation', [
            'tenant' => $tenant->slug,
            'bookingCode' => $appointment->booking_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $bookingCode, CalendarService $calendarService): View
    {
        $appointment = Appointment::with(['barber', 'service', 'customer'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $event = $calendarService->eventFromBarberAppointment($tenant, $appointment);

        $whatsappMessage = sprintf(
            "Confirmación de cita en %s\nServicio: %s (%d min)\nBarbero: %s\nFecha: %s · %s - %s\nCódigo: %s%s",
            $tenant->name,
            $appointment->service->name,
            $appointment->service->duration_minutes,
            $appointment->barber->name,
            $appointment->date->format('d/m/Y'),
            substr((string) $appointment->start_time, 0, 5),
            substr((string) $appointment->end_time, 0, 5),
            $appointment->booking_code,
            $tenant->address ? "\nDirección: ".$tenant->address : ''
        );

        return view('public.booking-confirmation', [
            'tenant' => $tenant,
            'appointment' => $appointment,
            'googleCalendarUrl' => $calendarService->buildGoogleCalendarUrl($event),
            'whatsappConfirmUrl' => $tenant->whatsappUrl($whatsappMessage),
            'icsDownloadUrl' => route('calendar.event.download', [
                'tenant' => $tenant->slug,
                'module' => Module::KEY_BARBERIA,
                'bookingCode' => $appointment->booking_code,
            ]),
        ]);
    }

    protected function isBookingAvailable(Tenant $tenant): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule(Module::KEY_BARBERIA);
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

        while (count($days) < 12) {
            if (! $cursor->isSunday()) {
                $days[] = [
                    'value' => $cursor->format('Y-m-d'),
                    'day_name' => $dayNames[(int) $cursor->dayOfWeek],
                    'day_num' => $cursor->format('d'),
                    'month' => $monthNames[(int) $cursor->month],
                ];
            }
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * @return array<int, string>
     */
    protected function computeAvailableSlots(Barber $barber, BarberService $service, Carbon $date): array
    {
        $existingAppointments = Appointment::query()
            ->where('barber_id', $barber->getKey())
            ->whereDate('date', $date->format('Y-m-d'))
            ->get(['start_time', 'end_time', 'status']);

        $takenStartTimes = $existingAppointments
            ->pluck('start_time')
            ->map(fn ($t) => substr((string) $t, 0, 5))
            ->all();

        $activeIntervals = $existingAppointments
            ->filter(fn ($a) => $a->status !== Appointment::STATUS_CANCELLED)
            ->map(function ($a) use ($date): array {
                return [
                    'start' => Carbon::parse($date->format('Y-m-d').' '.$a->start_time, config('app.timezone')),
                    'end' => Carbon::parse($date->format('Y-m-d').' '.$a->end_time, config('app.timezone')),
                ];
            });

        $windows = [
            ['09:30', '13:30'],
            ['16:00', '20:00'],
        ];

        $now = now(config('app.timezone'))->addMinutes(15);
        $slots = [];

        foreach ($windows as [$open, $close]) {
            $cursor = Carbon::parse($date->format('Y-m-d').' '.$open, config('app.timezone'));
            $windowClose = Carbon::parse($date->format('Y-m-d').' '.$close, config('app.timezone'));

            while ($cursor->copy()->addMinutes($service->duration_minutes)->lte($windowClose)) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($service->duration_minutes);
                $label = $slotStart->format('H:i');

                $isPast = $date->isToday() && $slotStart->lt($now);
                $isExactTaken = in_array($label, $takenStartTimes, true);
                $overlaps = $activeIntervals->contains(function (array $interval) use ($slotStart, $slotEnd): bool {
                    return $slotStart->lt($interval['end']) && $slotEnd->gt($interval['start']);
                });

                if (! $isPast && ! $isExactTaken && ! $overlaps) {
                    $slots[] = $label;
                }

                $cursor->addMinutes(30);
            }
        }

        return $slots;
    }
}
