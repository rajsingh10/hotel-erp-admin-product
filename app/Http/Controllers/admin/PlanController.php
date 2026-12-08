<?php

namespace App\Http\Controllers\admin;

use App\Models\Plan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PlanPermissionSyncService;

class PlanController extends Controller
{
    private function ensurePlanColumns(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('plans')) {
                \Illuminate\Support\Facades\Schema::create('plans', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->decimal('price', 10, 2)->nullable();
                    $table->decimal('discount_percent', 5, 2)->nullable()->default(0.00);
                    $table->decimal('final_price', 10, 2)->nullable();
                    $table->decimal('total_amount', 10, 2)->nullable();
                    $table->decimal('total_price', 10, 2)->nullable();
                    $table->decimal('renewal_price', 10, 2)->nullable();
                    $table->string('duration')->nullable()->default('month');
                    $table->date('start_date')->nullable();
                    $table->date('end_date')->nullable();
                    $table->string('subtitle')->nullable();
                    $table->integer('user_limit')->nullable();
                    $table->integer('branch_limit')->nullable();
                    $table->integer('storage_limit')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedBigInteger('sub_branch_id')->nullable();
                    $table->json('features')->nullable();
                    $table->json('sub_modules')->nullable();
                    $table->timestamps();
                });
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('plan_features')) {
                \Illuminate\Support\Facades\Schema::create('plan_features', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('plan_id');
                    $table->string('feature');
                    $table->timestamps();
                });
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('users') && !\Illuminate\Support\Facades\Schema::hasColumn('users', 'plan_id')) {
                \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->unsignedBigInteger('plan_id')->nullable()->after('branch_id');
                });
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('plans') && !\Illuminate\Support\Facades\Schema::hasColumn('plans', 'billing_anchor_day')) {
                \Illuminate\Support\Facades\Schema::table('plans', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->unsignedTinyInteger('billing_anchor_day')->nullable()->after('duration');
                });
            }
        } catch (\Throwable) {}
    }

    public function index()
    {
        $this->ensurePlanColumns();
        $plans = Plan::latest()->get();

        return view('plans.planlist', compact('plans'));
    }

    public function create()
    {
        $this->ensurePlanColumns();
        return view('plans.addplan');
    }

    protected function validatePlan(Request $request, $id = null): array
    {
        return $request->validate([
            'name'             => 'required|string|max:255',
            'price'            => 'nullable|numeric|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'final_price'      => 'nullable|numeric|min:0',
            'total_amount'     => 'nullable|numeric|min:0',
            'total_price'      => 'nullable|numeric|min:0',
            'start_date'       => 'nullable|date',
            'end_date'         => 'nullable|date',
            'duration'         => 'nullable|string',
            'subtitle'         => 'nullable|string',
            'user_limit'       => 'nullable|integer|min:0',
            'branch_limit'     => 'nullable',
            'storage_limit'    => 'nullable|integer|min:0',
            'is_active'        => 'required|boolean',
            'features'         => 'nullable|string',
            'sub_branch_id'    => 'nullable|integer',
            'renewal_price'    => 'nullable|numeric|min:0',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePlan($request);
        $featuresArray = [];
        if (!empty($validated['features'])) {
            $featuresArray = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $validated['features']))));
        }

        $plan = null;
        DB::transaction(function () use ($validated, $featuresArray, &$plan) {
            $plan = Plan::create([
                'name'             => $validated['name'],
                'price'            => $validated['price']            ?? null,
                'discount_percent' => $validated['discount_percent'] ?? 0,
                'final_price'      => $validated['final_price']      ?? null,
                'renewal_price'    => $validated['renewal_price']    ?? null,
                'total_amount'     => $validated['total_amount']     ?? null,
                'total_price'      => $validated['total_price']      ?? ($validated['total_amount'] ?? null),
                'duration'         => $validated['duration']         ?? 'month',
                'start_date'       => $validated['start_date']       ?? null,
                'end_date'         => $validated['end_date']         ?? null,
                'subtitle'         => $validated['subtitle']         ?? null,
                'user_limit'       => $validated['user_limit']       ?? null,
                'branch_limit'     => $validated['branch_limit']     ?? null,
                'storage_limit'    => $validated['storage_limit']    ?? null,
                'is_active'        => $validated['is_active'],
                'sub_branch_id'    => $validated['sub_branch_id']    ?? null,
                'features'         => $featuresArray,
            ]);
        });

        // Synchronize permissions and modules according to this plan
        if ($plan && $plan->is_active) {
            PlanPermissionSyncService::syncPlanModulesAndPermissions($plan);
        }

        return redirect()->route('plans.planlist')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        $this->ensurePlanColumns();
        return view('plans.editplan', compact('plan'));
    }

    public function show(Plan $plan)
    {
        return redirect()->route('plans.edit', $plan);
    }

    public function update(Request $request, Plan $plan)
    {
        $this->ensurePlanColumns();
        $validated = $this->validatePlan($request, $plan->id);
        $featuresArray = [];
        if (!empty($validated['features'])) {
            $featuresArray = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $validated['features']))));
        }

        DB::transaction(function () use ($plan, $validated, $featuresArray) {
            $updateData = $validated;
            $updateData['features'] = $featuresArray;
            $plan->update($updateData);
        });

        // Synchronize permissions and modules according to this updated plan
        if ($plan->is_active) {
            PlanPermissionSyncService::syncPlanModulesAndPermissions($plan);
        }

        return redirect()->route('plans.planlist')->with('success', 'Plan updated successfully.');
    }

    public function destroy(Plan $plan)
    {
        $this->ensurePlanColumns();
        DB::transaction(function () use ($plan) {
            $plan->delete();
        });

        // Re-synchronize modules and permissions for remaining active plan
        PlanPermissionSyncService::syncPlanModulesAndPermissions();

        return redirect()->route('plans.planlist')->with('success', 'Plan deleted successfully.');
    }

    public function myplan(Request $request)
    {
        $this->ensurePlanColumns();
        $user = auth()->user();
        $plan = $user->getActivePlan();

        if (!$plan) {
            return redirect()->route('auth.profile')->with('error', 'No active plan found.');
        }

        $tenant = $this->resolveTenantForPayment($request);
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        // Sync latest validated subscription dates from Super Admin tenant payload if available
        if ($tenant && !empty($tenant['expiry_date']) && $plan) {
            $tenantExpiry = \Carbon\Carbon::parse($tenant['expiry_date'])->format('Y-m-d');
            $tenantStart = !empty($tenant['start_date']) ? \Carbon\Carbon::parse($tenant['start_date'])->format('Y-m-d') : null;
            $currentEndDate = !empty($plan->end_date) ? \Carbon\Carbon::parse($plan->end_date)->format('Y-m-d') : null;
            $currentStartDate = !empty($plan->start_date) ? \Carbon\Carbon::parse($plan->start_date)->format('Y-m-d') : null;
            $effectiveEndDate = $tenantExpiry ?: $currentEndDate;
            $originalStartDate = !empty($tenant['original_start_date']) ? \Carbon\Carbon::parse($tenant['original_start_date'])->format('Y-m-d') : null;
            
            $needsUpdate = false;
            $updateData = [];

            if ($currentEndDate !== $tenantExpiry) {
                $updateData['end_date'] = $tenantExpiry;
                $needsUpdate = true;
            }
            if (
                $tenantStart
                && $currentStartDate !== $tenantStart
                && (!$effectiveEndDate || $tenantStart < $effectiveEndDate)
                && !($originalStartDate && $tenantStart === $originalStartDate && $currentStartDate && $currentStartDate > $originalStartDate && (!$effectiveEndDate || $currentStartDate < $effectiveEndDate))
            ) {
                $updateData['start_date'] = $tenantStart;
                $needsUpdate = true;
            }

            // Ensure start_date reflects the active subscription cycle ending on end_date
            $effectiveCycle = !empty($tenant['billing_cycle']) ? $tenant['billing_cycle'] : ($plan->duration ?: 'month');
            $activeEndDate = !empty($updateData['end_date']) ? \Carbon\Carbon::parse($updateData['end_date']) : (!empty($plan->end_date) ? \Carbon\Carbon::parse($plan->end_date) : null);
            if ($activeEndDate) {
                $expectedCycleStart = str_contains(strtolower($effectiveCycle), 'year')
                    ? $activeEndDate->copy()->subYear()
                    : $activeEndDate->copy()->subMonth();
                $currentActiveStart = !empty($updateData['start_date']) ? \Carbon\Carbon::parse($updateData['start_date']) : (!empty($plan->start_date) ? \Carbon\Carbon::parse($plan->start_date) : null);
                if (!$currentActiveStart || ($currentActiveStart->diffInDays($activeEndDate) > 35 && !str_contains(strtolower($effectiveCycle), 'year'))) {
                    $updateData['start_date'] = $expectedCycleStart->format('Y-m-d');
                    $needsUpdate = true;
                }
            }
            if (!empty($tenant['billing_cycle']) && $plan->duration !== (str_contains(strtolower($tenant['billing_cycle']), 'month') ? 'month' : 'year')) {
                $updateData['duration'] = str_contains(strtolower($tenant['billing_cycle']), 'month') ? 'month' : 'year';
                $needsUpdate = true;
            }

            $tenantUserLimit = $tenant['user_limit'] ?? ($tenant['max_user'] ?? null);
            $tenantBranchLimit = $tenant['branch_limit'] ?? ($tenant['max_branch'] ?? null);

            if ($tenantUserLimit !== null && (int)$plan->user_limit !== (int)$tenantUserLimit) {
                $updateData['user_limit'] = (int)$tenantUserLimit;
                $needsUpdate = true;
            }
            if ($tenantBranchLimit !== null && (int)$plan->branch_limit !== (int)$tenantBranchLimit) {
                $updateData['branch_limit'] = (int)$tenantBranchLimit;
                $needsUpdate = true;
            }
            if (!empty($tenant['billing_anchor_day']) && (int)($plan->billing_anchor_day ?? 0) !== (int)$tenant['billing_anchor_day']) {
                $updateData['billing_anchor_day'] = (int)$tenant['billing_anchor_day'];
                $needsUpdate = true;
            }

            if ($needsUpdate) {
                $plan->update($updateData);
                $plan->refresh();
            }
        }

        // Calculate automatic renewal schedule and overdue cycles
        $anchorService = app(\App\Services\BillingAnchorService::class);
        $renewalSchedule = $anchorService->calculateRenewalSchedule($plan);

        $paymentHistory = [];

        // 1. Fetch official transactions/payments from Super Admin for this client
        if ($clientId) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(6)->withHeaders([
                    'X-Tenant-Secret' => config('tenant.secret'),
                ])->post("{$superAdminBase}/api/tenant/billing-history", [
                    'client_id' => $clientId,
                ]);

                if ($resp->successful() && !empty($resp->json('data'))) {
                    $paymentHistory = $resp->json('data');
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed fetching billing history from Super Admin: ' . $e->getMessage());
            }
        }

        // 2. Local fallback if Super Admin transactions could not be fetched
        if (empty($paymentHistory)) {
            if (!empty($user->branch_id)) {
                $planHistory = \App\Models\Plan::where('sub_branch_id', $user->branch_id)->latest('id')->get();
            } else {
                $planHistory = \App\Models\Plan::whereNull('sub_branch_id')->orWhere('sub_branch_id', $user->id)->latest('id')->get();
            }
        } else {
            $planHistory = [];
        }

        $transactions = $paymentHistory;

        return view('plans.myplan', compact('user', 'plan', 'planHistory', 'paymentHistory', 'transactions', 'renewalSchedule'));
    }

    /**
     * Get available upgrade plans from Super Admin (or local plans fallback).
     */
    public function getUpgradePlans(Request $request)
    {
        $tenant = tenant();
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);
        $memberships = [];

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(6)->get("{$superAdminBase}/api/memberships", [
                'status' => 'Active',
            ]);

            if ($resp->successful() && !empty($resp->json('data'))) {
                $memberships = $resp->json('data');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed fetching memberships from Super Admin: ' . $e->getMessage());
        }

        // Current active plan
        $currentPlan = auth()->user()->getActivePlan();

        return response()->json([
            'success' => true,
            'current_plan' => $currentPlan,
            'tenant' => $tenant,
            'available_plans' => $memberships,
        ]);
    }

    /**
     * Create Razorpay order via Super Admin's Razorpay API.
     */
    public function createRazorpayOrder(Request $request)
    {
        $validated = $request->validate([
            'payment_type' => 'required|in:renewal,upgrade',
            'amount' => 'required|numeric|min:1',
            'membership_id' => 'nullable|integer',
            'billing_cycle' => 'nullable|string',
        ]);

        $tenant = $this->resolveTenantForPayment($request);
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        $user = auth()->user();
        $customerName = $tenant['client_name'] ?? $user?->name ?? $request->input('name', 'Customer');
        $payload = [
            'amount' => (float) $validated['amount'],
            'client_id' => $clientId,
            'payment_type' => $validated['payment_type'],
            'name' => $customerName,
            'email' => $user?->email ?? $request->input('email', ''),
            'contact' => $user?->mobile ?? $user?->phone ?? $request->input('contact', ''),
            'description' => $validated['payment_type'] === 'renewal' 
                ? 'Plan renewal payment for ' . $customerName
                : 'Plan upgrade payment for ' . $customerName,
        ];

        if ($validated['payment_type'] === 'renewal') {
            $cycles = (int) ($request->input('cycles_count') ?? $request->input('cycles_charged') ?? $request->input('cycles') ?? 1);
            $payload['cycles_count'] = $cycles;
            $payload['cycles_charged'] = $cycles;
            $payload['anchor_mode'] = $request->input('anchor_mode', 'keep_anchor_charge_all');
            $payload['new_end_date'] = $request->input('new_end_date');
            $payload['renewal_date'] = $request->input('renewal_date');
            $payload['discount_amount'] = (float) ($request->input('discount_amount') ?? 0);
            $payload['notes'] = $request->input('notes');
        }

        if ($validated['payment_type'] === 'upgrade' && !empty($validated['membership_id'])) {
            $payload['membership_id'] = $validated['membership_id'];
            $payload['billing_cycle'] = $validated['billing_cycle'] ?? 'yearly';
        }

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(10)->post("{$superAdminBase}/api/razorpay/create-order", $payload);

            if ($resp->successful() && !empty($resp->json('data'))) {
                return response()->json([
                    'success' => true,
                    'order' => $resp->json('data'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $resp->json('message') ?? 'Failed to initialize payment gateway order.',
                'error' => $resp->json(),
            ], 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to connect to Super Admin payment gateway: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify payment with Super Admin and synchronously sync client's local DB.
     */
    public function verifyRazorpayPayment(Request $request)
    {
        $validated = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'payment_type' => 'required|in:renewal,upgrade',
            'amount' => 'required|numeric',
            'membership_id' => 'nullable|integer',
            'billing_cycle' => 'nullable|string',
        ]);

        $tenant = $this->resolveTenantForPayment($request);
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        try {
            $anchorMode = $request->input('anchor_mode', 'keep_anchor_charge_all');
            $reqNewEndDate = $request->input('new_end_date');
            $reqRenewalDate = $request->input('renewal_date');

            $cycles = (int) ($request->input('cycles_count') ?? $request->input('cycles_charged') ?? $request->input('cycles') ?? 1);

            // 1. Verify payment with Super Admin API
            $verifyResp = \Illuminate\Support\Facades\Http::timeout(12)->post("{$superAdminBase}/api/razorpay/verify-payment", [
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
                'razorpay_signature' => $validated['razorpay_signature'],
                'client_id' => $clientId,
                'payment_type' => $validated['payment_type'],
                'amount' => $validated['amount'],
                'billing_cycle' => $validated['billing_cycle'] ?? null,
                'anchor_mode' => $anchorMode,
                'renewal_date' => $reqRenewalDate,
                'new_end_date' => $reqNewEndDate,
                'cycles_count' => $cycles,
                'cycles_charged' => $cycles,
                'discount_amount' => $request->input('discount_amount'),
                'notes' => $request->input('notes'),
            ]);

            if (!$verifyResp->successful() || !$verifyResp->json('success')) {
                \Illuminate\Support\Facades\Log::warning('Super Admin Razorpay verification rejected', [
                    'status' => $verifyResp->status(),
                    'response' => $verifyResp->json() ?? $verifyResp->body(),
                    'payload' => [
                        'order_id' => $validated['razorpay_order_id'],
                        'payment_id' => $validated['razorpay_payment_id'],
                    ]
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $verifyResp->json('message') ?? 'Payment verification failed at Super Admin.',
                ], 400);
            }

            // 2. Clear tenant lookup cache so next request fetches fresh dates from Super Admin
            if ($tenant && !empty($tenant['domain'])) {
                app(\App\Services\Tenancy\TenantManager::class)->forgetCachedHost($tenant['domain']);
            }

            // 3. Update the local client tenant database immediately & accurately
            $hasTenantConn = !empty(config('database.connections.tenant.database'));
            $currentPlan = auth()->user()?->getActivePlan()
                ?? auth()->user()?->getLatestPlan()
                ?? ($hasTenantConn ? \App\Models\Plan::on('tenant')->latest('id')->first() : \App\Models\Plan::latest('id')->first());

            if ($validated['payment_type'] === 'renewal') {
                $today = \Carbon\Carbon::today('Asia/Kolkata');
                $renewalResult = $this->applyLocalPlanRenewal($currentPlan, [
                    'amount' => (float)$validated['amount'],
                    'billing_cycle' => $validated['billing_cycle'] ?? null,
                    'anchor_mode' => $anchorMode,
                    'renewal_date' => $reqRenewalDate,
                    'new_end_date' => $reqNewEndDate,
                    'today' => $today,
                ]);

                try {
                    $txConn = !empty(config('database.connections.tenant.database')) ? 'tenant' : config('database.default');
                    if (\Illuminate\Support\Facades\Schema::connection($txConn)->hasTable('transactions')) {
                        \App\Models\Transaction::on($txConn)->create([
                            'plan_id' => $currentPlan?->id,
                            'user_id' => auth()->id(),
                            'razorpay_order_id' => $validated['razorpay_order_id'],
                            'razorpay_payment_id' => $validated['razorpay_payment_id'],
                            'amount' => (float)$validated['amount'],
                            'base_amount' => (float)$validated['amount'],
                            'unit_amount' => (float)($renewalResult['unit_amount'] ?? 0),
                            'discount_amount' => (float)($request->input('discount_amount') ?? 0),
                            'cycles_charged' => (int)($renewalResult['cycles_charged'] ?? 1),
                            'anchor_mode' => $anchorMode,
                            'currency' => 'INR',
                            'status' => 'paid',
                            'payment_method' => 'Razorpay',
                            'payment_type' => 'renewal',
                            'period_start' => $renewalResult['start_date'],
                            'period_end' => $renewalResult['end_date'],
                            'payment_date' => $reqRenewalDate ? \Carbon\Carbon::parse($reqRenewalDate)->toDateString() : $today->toDateString(),
                            'description' => 'Plan renewal payment',
                        ]);
                    }
                } catch (\Throwable $txEx) {
                    \Illuminate\Support\Facades\Log::warning('Local transaction record error: ' . $txEx->getMessage());
                }
            } elseif ($validated['payment_type'] === 'upgrade' && !empty($validated['membership_id'])) {
                $membershipResp = \Illuminate\Support\Facades\Http::timeout(6)->get("{$superAdminBase}/api/memberships/{$validated['membership_id']}");
                $membershipData = $membershipResp->successful() ? $membershipResp->json('data') : null;

                $cycle = !empty($validated['billing_cycle']) ? strtolower(trim((string)$validated['billing_cycle'])) : 'year';
                $today = \Carbon\Carbon::today('Asia/Kolkata');
                $startDate = $today->toDateString();
                $endDate = str_contains($cycle, 'month') 
                    ? $today->copy()->addMonth()->toDateString() 
                    : $today->copy()->addYear()->toDateString();

                $planName = $membershipData['name'] ?? 'Upgraded Plan';
                $features = !empty($membershipData['features']) && is_array($membershipData['features'])
                    ? $membershipData['features']
                    : ($currentPlan ? $currentPlan->features : []);

                // Deactivate current active plans
                \App\Models\Plan::query()->update(['is_active' => 0]);

                // Create new plan
                $newPlan = \App\Models\Plan::create([
                    'name' => $planName,
                    'price' => (float)$validated['amount'],
                    'discount_percent' => 0,
                    'final_price' => (float)$validated['amount'],
                    'total_amount' => (float)$validated['amount'],
                    'total_price' => (float)$validated['amount'],
                    'renewal_price' => $membershipData['renewal_price'] ?? null,
                    'duration' => str_contains($cycle, 'month') ? 'month' : 'year',
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_active' => 1,
                    'user_limit' => $membershipData['user_limit'] ?? ($currentPlan->user_limit ?? null),
                    'branch_limit' => $membershipData['branch_limit'] ?? ($currentPlan->branch_limit ?? null),
                    'storage_limit' => $membershipData['storage_limit'] ?? ($currentPlan->storage_limit ?? null),
                    'features' => $features,
                ]);

                \App\Models\User::where('role', 'admin')->orWhere('id', auth()->id())->update([
                    'plan_id' => $newPlan->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment verified and plan updated successfully!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error during payment processing: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process renewal directly (Cash / Offline payment or Admin confirmation).
     */
    public function processRenewalDirect(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'anchor_mode' => 'nullable|string',
            'new_end_date' => 'nullable|date',
            'renewal_date' => 'nullable|date',
            'cycles_count' => 'nullable|integer',
            'cycles_charged' => 'nullable|integer',
            'discount_amount' => 'nullable|numeric',
            'base_amount' => 'nullable|numeric',
            'tax_amount' => 'nullable|numeric',
            'total_amount' => 'nullable|numeric',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $tenant = $this->resolveTenantForPayment($request);
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        $today = \Carbon\Carbon::today();
        $anchorMode = $request->input('anchor_mode', 'keep_anchor_charge_all');
        $renewalDate = $request->input('renewal_date') ? \Carbon\Carbon::parse($request->input('renewal_date'))->toDateString() : $today->toDateString();
        
        $currentPlan = auth()->user()->getActivePlan() 
            ?? auth()->user()->getLatestPlan() 
            ?? \App\Models\Plan::latest('id')->first();

        $renewalResult = $this->applyLocalPlanRenewal($currentPlan, [
            'amount' => (float)$validated['amount'],
            'billing_cycle' => $request->input('billing_cycle'),
            'anchor_mode' => $anchorMode,
            'renewal_date' => $renewalDate,
            'new_end_date' => $request->input('new_end_date'),
            'today' => $today,
        ]);

        $newEndDate = $renewalResult['end_date'];
        $anchorDay = $renewalResult['billing_anchor_day'];
        $activeStartDate = $renewalResult['start_date'];

        // 2. Synchronize to Super Admin
        try {
            \Illuminate\Support\Facades\Http::timeout(10)->post("{$superAdminBase}/api/tenant/record-renewal", [
                'client_id' => $clientId,
                'tenant_id' => $tenant['id'] ?? null,
                'domain' => $tenant['domain'] ?? request()->getHost(),
                'amount' => (float)$validated['amount'],
                'base_amount' => (float)($request->input('base_amount') ?? $validated['amount']),
                'tax_amount' => (float)($request->input('tax_amount') ?? 0),
                'unit_amount' => (float)($request->input('unit_amount') ?? $renewalResult['unit_amount'] ?? 0),
                'discount_amount' => (float)($request->input('discount_amount') ?? 0),
                'cycles_count' => (int)($request->input('cycles_count') ?? $renewalResult['cycles_charged'] ?? 1),
                'cycles_charged' => (int)($request->input('cycles_charged') ?? $renewalResult['cycles_charged'] ?? 1),
                'anchor_mode' => $anchorMode,
                'start_date' => $activeStartDate,
                'end_date' => $newEndDate,
                'new_end_date' => $newEndDate,
                'renewal_date' => $renewalDate,
                'payment_method' => $request->input('payment_method', 'Cash'),
                'notes' => $request->input('notes', 'Direct renewal from client CRM'),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('processRenewalDirect sync error: ' . $e->getMessage());
        }

        // 3. Clear tenant host cache
        if ($tenant && !empty($tenant['domain'])) {
            app(\App\Services\Tenancy\TenantManager::class)->forgetCachedHost($tenant['domain']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Plan renewed successfully!',
            'new_end_date' => $newEndDate,
            'start_date' => $activeStartDate,
            'billing_anchor_day' => $anchorDay,
        ]);
    }

    /**
     * Shared local plan renewal logic using BillingAnchorService.
     * Ensures end_date > start_date and preserves single-cycle unit renewal_price.
     */
    protected function applyLocalPlanRenewal(?\App\Models\Plan $currentPlan, array $params): array
    {
        $today = $params['today'] ?? \Carbon\Carbon::today();
        $anchorMode = $params['anchor_mode'] ?? 'keep_anchor_charge_all';
        $renewalDate = !empty($params['renewal_date'])
            ? \Carbon\Carbon::parse($params['renewal_date'])->toDateString()
            : $today->toDateString();

        $cycle = $currentPlan ? strtolower(trim((string)$currentPlan->duration)) : 'month';
        if (!empty($params['billing_cycle'])) {
            $cycle = strtolower(trim((string)$params['billing_cycle']));
        }
        $normalizedCycle = str_contains($cycle, 'month') ? 'month' : 'year';

        $anchorService = app(\App\Services\BillingAnchorService::class);
        $schedule = $currentPlan ? $anchorService->calculateRenewalSchedule($currentPlan, $today) : null;

        $anchorDay = ($anchorMode === 'reset_anchor')
            ? (int)\Carbon\Carbon::parse($renewalDate)->day
            : ($schedule ? $schedule['billing_anchor_day'] : (int)($currentPlan->billing_anchor_day ?? $today->day));

        if ($anchorMode === 'reset_anchor') {
            $activeStartDate = $renewalDate;
            $newEndDate = !empty($params['new_end_date'])
                ? \Carbon\Carbon::parse($params['new_end_date'])->toDateString()
                : $anchorService->stepForwardOneCycle(\Carbon\Carbon::parse($activeStartDate), $anchorDay, $normalizedCycle)->toDateString();
        } else {
            $newEndDate = !empty($params['new_end_date'])
                ? \Carbon\Carbon::parse($params['new_end_date'])->toDateString()
                : ($schedule ? $schedule['suggested_end_date'] : $anchorService->stepForwardOneCycle($today, $anchorDay, $normalizedCycle)->toDateString());
            $activeStartDate = $schedule['suggested_start_date']
                ?? ($normalizedCycle === 'month'
                    ? \Carbon\Carbon::parse($newEndDate)->subMonthNoOverflow()->toDateString()
                    : \Carbon\Carbon::parse($newEndDate)->subYearNoOverflow()->toDateString());
        }

        // Guard: end_date must ALWAYS be strictly greater than start_date
        if (\Carbon\Carbon::parse($newEndDate)->lessThanOrEqualTo(\Carbon\Carbon::parse($activeStartDate))) {
            $newEndDate = $anchorService->stepForwardOneCycle(
                \Carbon\Carbon::parse($activeStartDate),
                $anchorDay,
                $normalizedCycle
            )->toDateString();
        }

        $unitAmount = $schedule['unit_renewal_price'] ?? ($currentPlan ? $anchorService->getUnitRenewalPrice($currentPlan) : 0.0);
        $cyclesCharged = (int)($schedule['total_cycles'] ?? 1);
        $planConn = !empty(config('database.connections.tenant.database')) ? 'tenant' : config('database.default');

        // Keep original start_date as-is on renewal (unless reset_anchor or missing)
        $preservedStartDate = ($anchorMode === 'reset_anchor')
            ? $renewalDate
            : ($currentPlan && !empty($currentPlan->start_date)
                ? \Carbon\Carbon::parse($currentPlan->start_date)->toDateString()
                : $activeStartDate);

        if ($currentPlan) {
            $currentPlan->update(['is_active' => 0]);

            $newPlan = \App\Models\Plan::on($planConn)->create([
                'name' => $currentPlan->name,
                'price' => $currentPlan->price ?? $unitAmount,
                'discount_percent' => $currentPlan->discount_percent ?? 0,
                'final_price' => $currentPlan->final_price ?? $unitAmount,
                'total_amount' => (float)($params['amount'] ?? 0),
                'total_price' => (float)($params['amount'] ?? 0),
                'renewal_price' => ((float)($currentPlan->renewal_price ?? 0)) > 0 ? $currentPlan->renewal_price : $unitAmount,
                'duration' => $normalizedCycle,
                'start_date' => $preservedStartDate,
                'end_date' => $newEndDate,
                'billing_anchor_day' => $anchorDay,
                'subtitle' => $currentPlan->subtitle,
                'user_limit' => $currentPlan->user_limit,
                'branch_limit' => $currentPlan->branch_limit,
                'storage_limit' => $currentPlan->storage_limit,
                'is_active' => 1,
                'sub_branch_id' => $currentPlan->sub_branch_id,
                'features' => $currentPlan->features,
                'sub_modules' => $currentPlan->sub_modules,
            ]);

            \App\Models\User::on($planConn)->where('role', 'admin')->orWhere('id', auth()->id())->update([
                'plan_id' => $newPlan->id,
            ]);
        }

        return [
            'start_date' => $preservedStartDate,
            'end_date' => $newEndDate,
            'billing_anchor_day' => $anchorDay,
            'unit_amount' => $unitAmount,
            'cycles_charged' => $cyclesCharged,
        ];
    }

    /**
     * Resolve tenant context (and configure tenant DB if needed) for unauthenticated renewal requests.
     */
    protected function resolveTenantForPayment(Request $request): ?array
    {
        $tenant = function_exists('tenant') ? tenant() : null;
        if (!empty($tenant) && !empty($tenant['client_id'])) {
            return $tenant;
        }

        try {
            $tenancy = app(\App\Services\Tenancy\TenantManager::class);
            $cleanHost = strtolower(preg_replace('#^https?://#', '', trim((string) $request->getHost())));
            $cleanHost = rtrim(explode('/', $cleanHost)[0], ':');
            $loginId = strtolower(trim((string) ($request->input('email') ?: $request->input('username') ?: '')));

            $allTenants = $tenancy->all();
            $matched = null;
            $reqClientId = (int) $request->input('client_id', 0);

            if ($reqClientId > 0) {
                foreach ($allTenants as $tItem) {
                    if ((int) ($tItem['client_id'] ?? 0) === $reqClientId) {
                        $matched = $tItem;
                        break;
                    }
                }
            }

            if (!$matched && $loginId !== '') {
                foreach ($allTenants as $tItem) {
                    $tUser = strtolower(trim((string) ($tItem['username'] ?? '')));
                    $tEmail = strtolower(trim((string) ($tItem['work_email'] ?? $tItem['email'] ?? '')));
                    if ($tUser === $loginId || $tEmail === $loginId) {
                        $matched = $tItem;
                        break;
                    }
                }
            }

            if (!$matched) {
                foreach ($allTenants as $tItem) {
                    $tDomain = strtolower(preg_replace('#^https?://#', '', trim((string) ($tItem['domain'] ?? ''))));
                    $tDomain = rtrim(explode('/', $tDomain)[0], ':');
                    if ($tDomain !== '' && ($tDomain === $cleanHost || str_contains($tDomain, $cleanHost))) {
                        $matched = $tItem;
                        break;
                    }
                }
            }

            if ($matched) {
                if (!empty($matched['db']['database']) && empty(config('database.connections.tenant.database'))) {
                    $baseConn = config('database.connections.mysql', []);
                    config([
                        'database.connections.tenant' => array_merge($baseConn, [
                            'driver' => $baseConn['driver'] ?? 'mysql',
                            'host' => $matched['db']['host'] ?? ($baseConn['host'] ?? '127.0.0.1'),
                            'port' => $matched['db']['port'] ?? ($baseConn['port'] ?? '3306'),
                            'database' => $matched['db']['database'],
                            'username' => $matched['db']['username'] ?? ($baseConn['username'] ?? ''),
                            'password' => $matched['db']['password'] ?? ($baseConn['password'] ?? ''),
                        ]),
                    ]);
                    \Illuminate\Support\Facades\DB::purge('tenant');
                }
                return $matched;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('resolveTenantForPayment error: ' . $e->getMessage());
        }

        return $tenant;
    }

    /**
     * Generate Tax Invoice / Receipt PDF for a subscription plan matching the design.
     */
    public function downloadInvoicePdf($id = null)
    {
        $user = auth()->user();
        $plan = $user->getActivePlan() ?? \App\Models\Plan::latest('id')->first();

        if (!$plan) {
            return redirect()->back()->with('error', 'Plan not found.');
        }

        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);
        $tenant = tenant() ?? [];
        $productId = $tenant['product_id'] ?? null;
        $projectId = $tenant['project_id'] ?? null;
        $clientId = $tenant['client_id'] ?? null;

        $companyDetails = [];
        $termsList = [];

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(5)->get($superAdminBase . '/api/invoice-details', [
                'product_id' => $productId,
                'project_id' => $projectId,
            ]);
            if ($resp->successful() && !empty($resp->json('data'))) {
                $data = $resp->json('data');
                $companyDetails = $data['company_details'] ?? [];
                $termsList = $data['terms'] ?? [];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Invoice details fetch error: ' . $e->getMessage());
        }

        $transactionId = request('transaction_id') ?: ($id && is_numeric($id) && $id > 10 ? $id : null);
        $transactionData = null;

        if ($clientId && $transactionId) {
            try {
                $txResp = \Illuminate\Support\Facades\Http::timeout(5)->withHeaders([
                    'X-Tenant-Secret' => config('tenant.secret'),
                ])->post("{$superAdminBase}/api/tenant/billing-history", [
                    'client_id' => $clientId,
                    'transaction_id' => $transactionId,
                ]);

                if ($txResp->successful() && !empty($txResp->json('data'))) {
                    $transactionData = $txResp->json('data')[0] ?? null;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed fetching specific transaction: ' . $e->getMessage());
            }
        }

        if (empty($companyDetails['company_name']) || $companyDetails['company_name'] === 'Fablead Developers') {
            $companyDetails['company_name'] = 'FABLEAD DEVELOPERS TECHNOLAB';
        }
        if (empty($companyDetails['address'])) {
            $companyDetails['address'] = 'Ascon Plaza, A/5001, nr. bhulka bhavan school, Behind Bulka Bhavan School, Adajan Gam, Adajan, Surat, Gujarat 395009';
        }
        if (empty($companyDetails['contact'])) {
            $companyDetails['contact'] = '1111111111';
        }
        if (empty($companyDetails['email'])) {
            $companyDetails['email'] = 'info@fableadtechnolabs.com';
        }

        if (empty($termsList)) {
            $termsList = [
                'This invoice is valid for the period mentioned in the order details.',
                'Payment is non-refundable once the service is activated.',
                'Renewal will be applicable as per the mentioned amount and validity.',
                'For any support or query, please contact us at the provided email or phone number.',
            ];
        }

        $customerName = $tenant['client_name'] ?? $user->name;
        $companyName = $tenant['brand_name'] ?? $tenant['client_name'] ?? $user->company_name ?? $customerName;
        $customerPhone = $user->mobile ?? $user->phone ?? ($tenant['phone'] ?? '');
        $customerEmail = $user->email;

        $invoiceYear = date('Y');
        $invoiceNo = $transactionData && !empty($transactionData['id'])
            ? 'INV-' . \Carbon\Carbon::parse($transactionData['created_at'])->format('Y') . '-' . str_pad((string)$transactionData['id'], 4, '0', STR_PAD_LEFT)
            : 'INV-' . $invoiceYear . '-' . str_pad((string)$plan->id, 4, '0', STR_PAD_LEFT);

        $orderId = $transactionData['razorpay_order_id'] ?? ($transactionData['id'] ?? (string)$plan->id);
        $orderDate = $transactionData && !empty($transactionData['created_at'])
            ? \Carbon\Carbon::parse($transactionData['created_at'])->format('d M Y')
            : ($plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('d M Y') : date('d M Y'));

        $paymentMethod = $transactionData['payment_method'] ?? 'Razorpay';
        $paymentStatus = 'Completed (Paid)';

        if ($transactionData) {
            $plan = clone $plan;
            if (!empty($transactionData['amount'])) {
                $plan->total_amount = (float) $transactionData['amount'];
                $plan->price = (float) $transactionData['amount'];
            }
            if (!empty($transactionData['plan_name'])) {
                $plan->name = $transactionData['plan_name'];
            }
            if (!empty($transactionData['billing_cycle'])) {
                $plan->duration = $transactionData['billing_cycle'];
            }
            if (!empty($transactionData['period_start'])) {
                $plan->start_date = $transactionData['period_start'];
            }
            if (!empty($transactionData['period_end'])) {
                $plan->end_date = $transactionData['period_end'];
            }
            if (!empty($transactionData['payment_type'])) {
                $plan->subtitle = ucfirst($transactionData['payment_type']) . ' Payment';
            }
        }

        $validity = ($plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('Y-m-d') : date('Y-m-d')) . ' to ' . ($plan->end_date ? \Carbon\Carbon::parse($plan->end_date)->format('Y-m-d') : date('Y-m-d'));

        $featuredModules = [];
        if (!empty($tenant['modules']) && is_array($tenant['modules'])) {
            $featuredModules = array_values($tenant['modules']);
        } elseif (!empty($plan->features) && is_array($plan->features)) {
            $featuredModules = array_values($plan->features);
        } else {
            $featuredModules = ['Rooms & Tables', 'Products', 'Orders', 'Invoices', 'Purchases', 'Staff', 'Settings'];
        }

        $productTitle = $tenant['product_code'] ?? 'HOTEL';

        $pdfData = [
            'company' => $companyDetails,
            'customer' => [
                'name' => $customerName,
                'company' => $companyName,
                'phone' => $customerPhone,
                'email' => $customerEmail,
            ],
            'order' => [
                'status' => $paymentStatus,
                'invoice_no' => $invoiceNo,
                'order_id' => $orderId,
                'date' => $orderDate,
                'payment_method' => $paymentMethod,
                'validity' => $validity,
            ],
            'plan' => $plan,
            'product_title' => $productTitle,
            'featured_modules' => $featuredModules,
            'terms' => $termsList,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('plans.invoice_pdf', $pdfData)
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        return $pdf->stream('Invoice_' . $invoiceNo . '.pdf');
    }
}
