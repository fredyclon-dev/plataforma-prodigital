<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Module;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\StripeWebhookService;
use App\Services\Contracts\ContractService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(Request $request): View
    {
        $modules = Module::where('is_active', true)
            ->where('key', '!=', Module::KEY_TESORERIA)
            ->orderBy('id')
            ->get();

        $requestedKey = (string) $request->query('module', '');
        $selectedModuleKey = $modules->contains('key', $requestedKey)
            ? $requestedKey
            : ($modules->first()?->key ?? Module::KEY_BARBERIA);

        return view('onboarding.register', [
            'modules' => $modules,
            'selectedModuleKey' => $selectedModuleKey,
        ]);
    }

    public function store(Request $request, ContractService $contractService): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:150'],
            'nif' => ['required', 'string', 'min:8', 'max:32'],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'brand_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'module_key' => ['required', 'exists:modules,key'],
            'owner_name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'business_name.required' => 'Indica el nombre comercial de tu negocio.',
            'nif.required' => 'El NIF o CIF es obligatorio para emitir el contrato.',
            'email.unique' => 'Ya existe una cuenta registrada con este correo electrónico.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $module = Module::where('key', $validated['module_key'])
            ->where('is_active', true)
            ->firstOrFail();

        [$tenant, $user] = DB::transaction(function () use ($validated, $module): array {
            $user = User::create([
                'name' => trim($validated['owner_name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'is_superadmin' => false,
            ]);

            $tenant = Tenant::create([
                'name' => trim($validated['business_name']),
                'slug' => Tenant::generateUniqueSlug($validated['business_name']),
                'nif' => strtoupper(trim($validated['nif'])),
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'brand_color' => $validated['brand_color'],
                'status' => Tenant::STATUS_PENDING,
                'subscription_status' => 'incomplete',
            ]);

            $tenant->users()->attach($user->getKey(), ['role' => 'owner']);

            TenantModule::create([
                'tenant_id' => $tenant->getKey(),
                'module_id' => $module->getKey(),
                'status' => TenantModule::STATUS_SUSPENDED,
                'activated_at' => null,
            ]);

            return [$tenant, $user];
        });

        Auth::login($user);

        $contractService->initiateForTenant($tenant, $user, $module);

        return redirect()->route('onboarding.contract.show', ['tenant' => $tenant->slug]);
    }

    public function showContract(Tenant $tenant, ContractService $contractService): View
    {
        $this->authorizeTenantOwner($tenant);

        $contract = TenantContext::runFor($tenant, fn () => Contract::latest()->first());
        $tenantModule = $tenant->tenantModules()->with('module')->first();

        return view('onboarding.contract', [
            'tenant' => $tenant,
            'contract' => $contract,
            'module' => $tenantModule?->module,
            'isSandbox' => $contractService->isSandbox(),
        ]);
    }

    public function signContract(Request $request, Tenant $tenant, ContractService $contractService): RedirectResponse
    {
        $this->authorizeTenantOwner($tenant);

        $request->validate([
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => 'Debes aceptar las condiciones del contrato y la política RGPD para firmar.',
        ]);

        $contract = TenantContext::runFor($tenant, fn () => Contract::latest()->firstOrFail());

        if (! $contract->isSigned()) {
            TenantContext::runFor($tenant, fn () => $contractService->complete($contract));
        }

        return redirect()->route('onboarding.billing.show', ['tenant' => $tenant->slug]);
    }

    public function showBilling(Tenant $tenant, BillingService $billingService): View|RedirectResponse
    {
        $this->authorizeTenantOwner($tenant);

        $contract = TenantContext::runFor($tenant, fn () => Contract::latest()->first());
        if (! $contract || ! $contract->isSigned()) {
            return redirect()->route('onboarding.contract.show', ['tenant' => $tenant->slug])
                ->withErrors(['contract' => 'Completa primero la firma electrónica del contrato.']);
        }

        $tenantModule = $tenant->tenantModules()->with('module')->firstOrFail();

        return view('onboarding.billing', [
            'tenant' => $tenant,
            'contract' => $contract,
            'module' => $tenantModule->module,
            'isSandbox' => $billingService->isSandbox(),
        ]);
    }

    public function createCheckout(Tenant $tenant, BillingService $billingService): RedirectResponse
    {
        $this->authorizeTenantOwner($tenant);

        $contract = TenantContext::runFor($tenant, fn () => Contract::latest()->first());
        if (! $contract || ! $contract->isSigned()) {
            return redirect()->route('onboarding.contract.show', ['tenant' => $tenant->slug]);
        }

        $tenantModule = $tenant->tenantModules()->with('module')->firstOrFail();
        $session = $billingService->createCheckout($tenant, $tenantModule->module);

        return redirect()->away($session['checkout_url']);
    }

    public function showSandboxCheckout(Request $request, Tenant $tenant, BillingService $billingService): View
    {
        $this->authorizeTenantOwner($tenant);
        abort_unless($billingService->isSandbox(), 404);

        $tenantModule = $tenant->tenantModules()->with('module')->firstOrFail();

        return view('onboarding.sandbox-checkout', [
            'tenant' => $tenant,
            'module' => $tenantModule->module,
            'sessionId' => (string) $request->query('session_id', 'cs_test_sandbox_'.Str::lower(Str::random(12))),
        ]);
    }

    public function simulateSandboxWebhook(
        Request $request,
        Tenant $tenant,
        BillingService $billingService,
        StripeWebhookService $webhookService
    ): RedirectResponse {
        $this->authorizeTenantOwner($tenant);
        abort_unless($billingService->isSandbox(), 404);

        $validated = $request->validate([
            'outcome' => ['required', 'in:paid,failed'],
            'payment_method' => ['required', 'in:sepa_debit,card'],
        ]);

        $tenantModule = $tenant->tenantModules()->with('module')->firstOrFail();
        $customerId = $tenant->stripe_customer_id ?: 'cus_sandbox_'.Str::lower(Str::random(12));

        if ($validated['outcome'] === 'paid') {
            $payload = json_encode([
                'id' => 'evt_sandbox_'.Str::lower(Str::random(16)),
                'object' => 'event',
                'type' => 'checkout.session.completed',
                'data' => [
                    'object' => [
                        'id' => 'cs_test_sandbox_'.Str::lower(Str::random(14)),
                        'object' => 'checkout.session',
                        'customer' => $customerId,
                        'payment_status' => 'paid',
                        'metadata' => [
                            'tenant_id' => (string) $tenant->getKey(),
                            'module_key' => $tenantModule->module->key,
                            'payment_method' => $validated['payment_method'],
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR);

            $signature = $webhookService->signPayload($payload);
            $event = $webhookService->verifySignature($payload, $signature);
            $webhookService->handleEvent($event);

            return redirect()->to('/app/'.$tenant->slug);
        }

        $payload = json_encode([
            'id' => 'evt_sandbox_'.Str::lower(Str::random(16)),
            'object' => 'event',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_sandbox_'.Str::lower(Str::random(14)),
                    'object' => 'invoice',
                    'customer' => $customerId,
                    'metadata' => [
                        'tenant_id' => (string) $tenant->getKey(),
                        'module_key' => $tenantModule->module->key,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = $webhookService->signPayload($payload);
        $event = $webhookService->verifySignature($payload, $signature);
        $webhookService->handleEvent($event);

        return redirect()->route('onboarding.billing.show', ['tenant' => $tenant->slug])
            ->withErrors(['billing' => 'Pago rechazado en modo sandbox. El módulo ha quedado suspendido automáticamente.']);
    }

    protected function authorizeTenantOwner(Tenant $tenant): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTenant($tenant), 403);
    }
}
