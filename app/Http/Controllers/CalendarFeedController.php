<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\CourtBooking;
use App\Models\Module;
use App\Models\NailAppointment;
use App\Models\RestaurantReservation;
use App\Models\Tenant;
use App\Services\Calendar\CalendarService;
use Illuminate\Http\Response;

class CalendarFeedController extends Controller
{
    public function feed(Tenant $tenant, string $calendar_token, CalendarService $calendarService): Response
    {
        if (
            empty($tenant->calendar_token)
            || ! hash_equals((string) $tenant->calendar_token, $calendar_token)
        ) {
            abort(404);
        }

        $ics = $calendarService->generateTenantFeed($tenant);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$tenant->slug.'.ics"',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    public function downloadEvent(
        Tenant $tenant,
        string $module,
        string $bookingCode,
        CalendarService $calendarService
    ): Response {
        $event = match ($module) {
            Module::KEY_BARBERIA => $calendarService->eventFromBarberAppointment(
                $tenant,
                Appointment::with(['service', 'barber'])->where('booking_code', $bookingCode)->firstOrFail()
            ),
            Module::KEY_NAILS => $calendarService->eventFromNailAppointment(
                $tenant,
                NailAppointment::with(['service', 'specialist'])->where('booking_code', $bookingCode)->firstOrFail()
            ),
            Module::KEY_PISTAS => $calendarService->eventFromCourtBooking(
                $tenant,
                CourtBooking::with('court')->where('booking_code', $bookingCode)->firstOrFail()
            ),
            Module::KEY_RESTAURANTE => $calendarService->eventFromRestaurantReservation(
                $tenant,
                RestaurantReservation::with('table')->where('booking_code', $bookingCode)->firstOrFail()
            ),
            default => abort(404),
        };

        $ics = $calendarService->generateSingleEventIcs($event);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="reserva-'.$bookingCode.'.ics"',
        ]);
    }
}
