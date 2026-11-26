<?php

namespace App\Services\Calendar;

use App\Models\Appointment;
use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\RestaurantReservation;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\Carbon;

class CalendarService
{
    private const TIMEZONE = 'Europe/Madrid';

    /**
     * Generate an RFC 5545 iCalendar feed for the tenant's upcoming confirmed bookings across active modules.
     * RGPD strict: never expose customer email, phone, full surname, or sensitive notes.
     */
    public function generateTenantFeed(Tenant $tenant): string
    {
        $events = $this->collectUpcomingTenantEvents($tenant);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ProDigital Mallorca//Agenda Multi-Tenant//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escapeIcsText($tenant->name.' - Agenda'),
            'X-WR-TIMEZONE:'.self::TIMEZONE,
        ];

        $dtStamp = now('UTC')->format('Ymd\THis\Z');

        foreach ($events as $event) {
            $lines = array_merge($lines, $this->formatVEvent($event, $dtStamp));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'foldLine'], $lines))."\r\n";
    }

    /**
     * Generate a single-event RFC 5545 .ics file for an end-customer confirmation.
     *
     * @param  array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}  $event
     */
    public function generateSingleEventIcs(array $event): string
    {
        $dtStamp = now('UTC')->format('Ymd\THis\Z');

        $lines = array_merge([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ProDigital Mallorca//Reserva Cliente//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-TIMEZONE:'.self::TIMEZONE,
        ], $this->formatVEvent($event, $dtStamp), [
            'END:VCALENDAR',
        ]);

        return implode("\r\n", array_map([$this, 'foldLine'], $lines))."\r\n";
    }

    /**
     * Build a direct Google Calendar template URL for the customer.
     *
     * @param  array{title: string, description: string, location: string, start: Carbon, end: Carbon}  $event
     */
    public function buildGoogleCalendarUrl(array $event): string
    {
        $dates = $event['start']->copy()->timezone(self::TIMEZONE)->format('Ymd\THis')
            .'/'.$event['end']->copy()->timezone(self::TIMEZONE)->format('Ymd\THis');

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $event['title'],
            'dates' => $dates,
            'ctz' => self::TIMEZONE,
            'details' => $event['description'],
            'location' => $event['location'],
        ]);
    }

    /**
     * @return array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}
     */
    public function eventFromBarberAppointment(Tenant $tenant, Appointment $appointment): array
    {
        $date = $appointment->date->format('Y-m-d');
        $start = Carbon::parse($date.' '.$appointment->start_time, self::TIMEZONE);
        $end = Carbon::parse($date.' '.$appointment->end_time, self::TIMEZONE);

        return [
            'uid' => "barberia-{$appointment->booking_code}@prodigitalmallorca.com",
            'title' => ($appointment->service?->name ?? 'Cita').' · '.$tenant->name,
            'description' => sprintf(
                'Reserva %s | Profesional: %s | Duración: %d min',
                $appointment->booking_code,
                $appointment->barber?->name ?? 'Asignado',
                $appointment->service?->duration_minutes ?? 30
            ),
            'location' => $tenant->name,
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}
     */
    public function eventFromNailAppointment(Tenant $tenant, NailAppointment $appointment): array
    {
        $date = $appointment->date->format('Y-m-d');
        $start = Carbon::parse($date.' '.$appointment->start_time, self::TIMEZONE);
        $end = Carbon::parse($date.' '.$appointment->end_time, self::TIMEZONE);

        return [
            'uid' => "nails-{$appointment->booking_code}@prodigitalmallorca.com",
            'title' => ($appointment->service?->name ?? 'Tratamiento').' · '.$tenant->name,
            'description' => sprintf(
                'Reserva %s | Especialista: %s | Duración: %d min',
                $appointment->booking_code,
                $appointment->specialist?->name ?? 'Asignada',
                $appointment->service?->duration_minutes ?? 45
            ),
            'location' => $tenant->name,
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}
     */
    public function eventFromCourtBooking(Tenant $tenant, CourtBooking $booking): array
    {
        $date = $booking->date->format('Y-m-d');
        $start = Carbon::parse($date.' '.$booking->start_time, self::TIMEZONE);
        $end = Carbon::parse($date.' '.$booking->end_time, self::TIMEZONE);

        return [
            'uid' => "pistas-{$booking->booking_code}@prodigitalmallorca.com",
            'title' => ($booking->court?->name ?? 'Reserva de pista').' · '.$tenant->name,
            'description' => sprintf(
                'Reserva %s | Pista: %s | Importe: %s EUR',
                $booking->booking_code,
                $booking->court?->name ?? 'Pista',
                number_format((float) $booking->total_price, 2, ',', '.')
            ),
            'location' => $tenant->name,
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}
     */
    public function eventFromRestaurantReservation(Tenant $tenant, RestaurantReservation $reservation): array
    {
        $date = $reservation->date->format('Y-m-d');
        $start = Carbon::parse($date.' '.$reservation->time_slot, self::TIMEZONE);
        $end = $start->copy()->addMinutes(90);

        return [
            'uid' => "restaurante-{$reservation->booking_code}@prodigitalmallorca.com",
            'title' => sprintf('Reserva mesa (%d pers.) · %s', $reservation->party_size, $tenant->name),
            'description' => sprintf(
                'Reserva %s | Comensales: %d | Zona: %s',
                $reservation->booking_code,
                $reservation->party_size,
                RestaurantReservation::ZONE_PREFERENCES[$reservation->zone_preference] ?? $reservation->zone_preference
            ),
            'location' => $tenant->name,
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * @return array<int, array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}>
     */
    protected function collectUpcomingTenantEvents(Tenant $tenant): array
    {
        $fromDate = now(self::TIMEZONE)->startOfDay()->format('Y-m-d');

        return TenantContext::runFor($tenant, function () use ($tenant, $fromDate): array {
            $events = [];

            if ($tenant->hasActiveModule(Module::KEY_BARBERIA)) {
                $appointments = Appointment::with(['service', 'barber', 'customer'])
                    ->whereDate('date', '>=', $fromDate)
                    ->where('status', Appointment::STATUS_CONFIRMED)
                    ->orderBy('date')
                    ->orderBy('start_time')
                    ->get();

                foreach ($appointments as $item) {
                    $firstName = $this->firstNameOnly($item->customer?->name);
                    $date = $item->date->format('Y-m-d');
                    $events[] = [
                        'uid' => "barberia-{$item->booking_code}@prodigitalmallorca.com",
                        'title' => sprintf('%s - %s (%s)', $item->service?->name ?? 'Cita', $firstName, $item->booking_code),
                        'description' => sprintf('Barbero: %s | Código: %s', $item->barber?->name ?? '-', $item->booking_code),
                        'location' => $tenant->name,
                        'start' => Carbon::parse($date.' '.$item->start_time, self::TIMEZONE),
                        'end' => Carbon::parse($date.' '.$item->end_time, self::TIMEZONE),
                    ];
                }
            }

            if ($tenant->hasActiveModule(Module::KEY_NAILS)) {
                $nailAppointments = NailAppointment::with(['service', 'specialist', 'customer'])
                    ->whereDate('date', '>=', $fromDate)
                    ->where('status', NailAppointment::STATUS_CONFIRMED)
                    ->orderBy('date')
                    ->orderBy('start_time')
                    ->get();

                foreach ($nailAppointments as $item) {
                    $firstName = $this->firstNameOnly($item->customer?->name);
                    $date = $item->date->format('Y-m-d');
                    $events[] = [
                        'uid' => "nails-{$item->booking_code}@prodigitalmallorca.com",
                        'title' => sprintf('%s - %s (%s)', $item->service?->name ?? 'Tratamiento', $firstName, $item->booking_code),
                        'description' => sprintf('Especialista: %s | Código: %s', $item->specialist?->name ?? '-', $item->booking_code),
                        'location' => $tenant->name,
                        'start' => Carbon::parse($date.' '.$item->start_time, self::TIMEZONE),
                        'end' => Carbon::parse($date.' '.$item->end_time, self::TIMEZONE),
                    ];
                }
            }

            if ($tenant->hasActiveModule(Module::KEY_PISTAS)) {
                $courtBookings = CourtBooking::with(['court', 'customer'])
                    ->whereDate('date', '>=', $fromDate)
                    ->where('status', CourtBooking::STATUS_CONFIRMED)
                    ->orderBy('date')
                    ->orderBy('start_time')
                    ->get();

                foreach ($courtBookings as $item) {
                    $firstName = $this->firstNameOnly($item->customer?->name);
                    $date = $item->date->format('Y-m-d');
                    $events[] = [
                        'uid' => "pistas-{$item->booking_code}@prodigitalmallorca.com",
                        'title' => sprintf('%s - %s (%s)', $item->court?->name ?? 'Pista', $firstName, $item->booking_code),
                        'description' => sprintf('Pista deportiva | Código: %s', $item->booking_code),
                        'location' => $tenant->name,
                        'start' => Carbon::parse($date.' '.$item->start_time, self::TIMEZONE),
                        'end' => Carbon::parse($date.' '.$item->end_time, self::TIMEZONE),
                    ];
                }
            }

            if ($tenant->hasActiveModule(Module::KEY_RESTAURANTE)) {
                $reservations = RestaurantReservation::with(['table', 'customer'])
                    ->whereDate('date', '>=', $fromDate)
                    ->whereIn('status', [RestaurantReservation::STATUS_CONFIRMED, RestaurantReservation::STATUS_SEATED])
                    ->orderBy('date')
                    ->orderBy('time_slot')
                    ->get();

                foreach ($reservations as $item) {
                    $firstName = $this->firstNameOnly($item->customer?->name);
                    $date = $item->date->format('Y-m-d');
                    $start = Carbon::parse($date.' '.$item->time_slot, self::TIMEZONE);
                    $events[] = [
                        'uid' => "restaurante-{$item->booking_code}@prodigitalmallorca.com",
                        'title' => sprintf('Mesa %d pers. - %s (%s)', $item->party_size, $firstName, $item->booking_code),
                        'description' => sprintf(
                            'Mesa: %s | Zona: %s | Código: %s',
                            $item->table?->name ?? 'Por asignar',
                            RestaurantReservation::ZONE_PREFERENCES[$item->zone_preference] ?? $item->zone_preference,
                            $item->booking_code
                        ),
                        'location' => $tenant->name,
                        'start' => $start,
                        'end' => $start->copy()->addMinutes(90),
                    ];
                }
            }

            return $events;
        });
    }

    /**
     * @param  array{uid: string, title: string, description: string, location: string, start: Carbon, end: Carbon}  $event
     * @return array<int, string>
     */
    protected function formatVEvent(array $event, string $dtStamp): array
    {
        return [
            'BEGIN:VEVENT',
            'UID:'.$event['uid'],
            'DTSTAMP:'.$dtStamp,
            'DTSTART;TZID='.self::TIMEZONE.':'.$event['start']->copy()->timezone(self::TIMEZONE)->format('Ymd\THis'),
            'DTEND;TZID='.self::TIMEZONE.':'.$event['end']->copy()->timezone(self::TIMEZONE)->format('Ymd\THis'),
            'SUMMARY:'.$this->escapeIcsText($event['title']),
            'DESCRIPTION:'.$this->escapeIcsText($event['description']),
            'LOCATION:'.$this->escapeIcsText($event['location']),
            'STATUS:CONFIRMED',
            'END:VEVENT',
        ];
    }

    protected function firstNameOnly(?string $fullName): string
    {
        $trimmed = trim((string) $fullName);
        if ($trimmed === '') {
            return 'Cliente';
        }

        $parts = preg_split('/\s+/', $trimmed);

        return $parts[0] ?? 'Cliente';
    }

    protected function escapeIcsText(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value
        );
    }

    protected function foldLine(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        return implode("\r\n ", str_split($line, 74));
    }
}
