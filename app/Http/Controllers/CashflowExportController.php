<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Cashflow\CashflowService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class CashflowExportController extends Controller
{
    public function __invoke(Request $request, Tenant $tenant, CashflowService $cashflowService): Response
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->canAccessTenant($tenant)) {
            abort(403);
        }

        if (! $tenant->hasActiveModule(Module::KEY_TESORERIA)) {
            abort(403, 'El módulo de tesorería no está activo para este negocio.');
        }

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'type' => ['nullable', 'in:income,expense'],
            'payment_method' => ['nullable', 'in:cash,card,transfer,sepa'],
        ]);

        $csv = $cashflowService->exportCsv($tenant, $validated);
        $filename = sprintf('tesoreria-%s-%s.csv', $tenant->slug, now()->format('Y-m'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
