<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\NailService;
use App\Models\NailSpecialist;
use App\Models\Tenant;
use App\Services\Calendar\CalendarService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicNailsController extends Controller
{
    public function show(Tenant $tenant): View
    {
        if (! $this->isAvailable($tenant)) {
            return view('public.booking-unavailable', ['tenant' => $tenant]);
        }

        $services = NailService::where('is_active', true)
            ->orderBy('category')
            ->orderBy('price')
            ->get();

        $specialists = NailSpecialist::where('is_active', true)
            ->orderBy('name')
            ->get();

        $galleryImages = collect($tenant->gallery_images ?? [])
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $whatsappUrl = $tenant->whatsappUrl(
            sprintf('Hola %s, quiero consultar disponibilidad para reservar cita.', $tenant->name)
        );

        return view('public.nails', [
            'tenant' => $tenant,
            'services' => $services,
            'specialists' => $specialists,
            'categories' => NailService::CATEGORIES,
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
            'specialist_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
        ]);

        $specialist = NailSpecialist::where('is_active', true)->find($validated['specialist_id']);
        $service = NailService::where('is_active', true)->find($validated['service_id']);

        if (! $specialist || ! $service) {
            return response()->json(['message' => 'Tratamiento o especialista no disponible en este negocio.'], 422);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        if ($date->isSunday()) {
            return response()->json(['slots' => []]);
        }

        return response()->json([
            'date' => $validated['date'],
            'duration_minutes' => $service->duration_minutes,
            'slots' => $this->computeAvailableSlots($specialist, $service, $date),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $this->isAvailable($tenant)) {
            abort(403, 'El módulo de citas de estética no está activo para este negocio.');
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'specialist_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'service_id.required' => 'Selecciona un tratamiento.',
            'specialist_id.required' => 'Selecciona una especialista.',
            'date.required' => 'Selecciona una fecha.',
            'start_time.required' => 'Selecciona una hora disponible.',
            'customer_name.required' => 'Indica tu nombre completo.',
            'customer_phone.required' => 'Indica un teléfono de contacto.',
        ]);

        $service = NailService::where('is_active', true)->find($validated['service_id']);
        $specialist = NailSpecialist::where('is_active', true)->find($validated['specialist_id']);

        if (! $service || ! $specialist) {
            return back()
                ->withInput()
                ->withErrors(['service_id' => 'El tratamiento o especialista seleccionado no pertenece a este negocio.']);
        }

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'], config('app.timezone'));
        $availableSlots = $this->computeAvailableSlots($specialist, $service, $date);

        if (! in_array($validated['start_time'], $availableSlots, true)) {
            return back()
                ->withInput()
                ->withErrors(['start_time' => 'Esa hora ya no está disponible. Elige otra franja.']);
        }

        $startTime = Carbon::createFromFormat('Y-m-d H:i', $validated['date'].' '.$validated['start_time'], config('app.timezone'));
        $endTime = $startTime->copy()->addMinutes($service->duration_minutes);

        try {
            $appointment = DB::transaction(function () use ($validated, $specialist, $service, $startTime, $endTime): NailAppointment {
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

                return NailAppointment::create([
                    'specialist_id' => $specialist->getKey(),
                    'service_id' => $service->getKey(),
                    'customer_id' => $customer->getKey(),
                    'date' => $validated['date'],
                    'start_time' => $startTime->format('H:i:s'),
                    'end_time' => $endTime->format('H:i:s'),
                    'status' => NailAppointment::STATUS_CONFIRMED,
                    'notes' => $notes,
                ]);
            });
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['start_time' => 'Esa franja acaba de ser reservada por otra clienta.']);
            }

            throw $e;
        }

        return redirect()->route('public.nails.confirmation', [
            'tenant' => $tenant->slug,
            'bookingCode' => $appointment->booking_code,
        ]);
    }

    public function confirmation(Tenant $tenant, string $bookingCode, CalendarService $calendarService): View
    {
        $appointment = NailAppointment::with(['specialist', 'service', 'customer'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $event = $calendarService->eventFromNailAppointment($tenant, $appointment);

        $whatsappMessage = sprintf(
            "Confirmación de cita en %s\nTratamiento: %s (%d min)\nEspecialista: %s\nFecha: %s · %s - %s\nCódigo: %s%s%s",
            $tenant->name,
            $appointment->service->name,
            $appointment->service->duration_minutes,
            $appointment->specialist->name,
            $appointment->date->format('d/m/Y'),
            substr((string) $appointment->start_time, 0, 5),
            substr((string) $appointment->end_time, 0, 5),
            $appointment->booking_code,
            $appointment->notes ? "\nPreferencias: ".$appointment->notes : '',
            $tenant->address ? "\nDirección: ".$tenant->address : ''
        );

        return view('public.nails-confirmation', [
            'tenant' => $tenant,
            'appointment' => $appointment,
            'googleCalendarUrl' => $calendarService->buildGoogleCalendarUrl($event),
            'whatsappConfirmUrl' => $tenant->whatsappUrl($whatsappMessage),
            'icsDownloadUrl' => route('calendar.event.download', [
                'tenant' => $tenant->slug,
                'module' => Module::KEY_NAILS,
                'bookingCode' => $appointment->booking_code,
            ]),
        ]);
    }

    protected function isAvailable(Tenant $tenant): bool
    {
        return $tenant->isActive() && $tenant->hasActiveModule(Module::KEY_NAILS);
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
    protected function computeAvailableSlots(NailSpecialist $specialist, NailService $service, Carbon $date): array
    {
        $existing = NailAppointment::query()
            ->where('specialist_id', $specialist->getKey())
            ->whereDate('date', $date->format('Y-m-d'))
            ->get(['start_time', 'end_time', 'status']);

        $takenStartTimes = $existing
            ->pluck('start_time')
            ->map(fn ($t) => substr((string) $t, 0, 5))
            ->all();

        $activeIntervals = $existing
            ->filter(fn ($a) => $a->status !== NailAppointment::STATUS_CANCELLED)
            ->map(fn ($a): array => [
                'start' => Carbon::parse($date->format('Y-m-d').' '.$a->start_time, config('app.timezone')),
                'end' => Carbon::parse($date->format('Y-m-d').' '.$a->end_time, config('app.timezone')),
            ]);

        $windows = [
            ['09:30', '14:00'],
            ['15:30', '20:00'],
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
                $isTaken = in_array($label, $takenStartTimes, true);
                $overlaps = $activeIntervals->contains(fn (array $i): bool => $slotStart->lt($i['end']) && $slotEnd->gt($i['start']));

                if (! $isPast && ! $isTaken && ! $overlaps) {
                    $slots[] = $label;
                }

                $cursor->addMinutes(30);
            }
        }

        return $slots;
    }
}
