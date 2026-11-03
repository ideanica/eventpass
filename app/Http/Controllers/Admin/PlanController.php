<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\PlanFeatures;
use App\Support\PlanLimits;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $query = Plan::orderBy('display_order')->orderBy('id');

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $plans = $query->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new Plan, 'mode' => 'create']);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Plan::create($data);

        return redirect()->route('admin.plans.index')->with('success', 'Plan berhasil dibuat!');
    }

    public function show(Plan $plan)
    {
        $plan->loadCount('entitlements');
        $plan->load(['entitlements' => fn ($q) => $q->latest()->limit(10), 'entitlements.event']);

        return view('admin.plans.show', compact('plan'));
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan, 'mode' => 'edit']);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $this->validated($request, $plan->id);
        $plan->update($data);

        // Snapshot entitlement existing TIDAK pernah disentuh di sini (by design).

        return redirect()->route('admin.plans.index')->with('success', 'Plan berhasil diperbarui. Entitlement existing tidak diubah.');
    }

    public function archive(Plan $plan)
    {
        $plan->update(['status' => $plan->status === 'archived' ? 'active' : 'archived']);

        return redirect()->route('admin.plans.index')->with(
            'success',
            $plan->status === 'archived'
                ? "Plan \"{$plan->name}\" diarsipkan — tidak bisa dipilih untuk alokasi baru; entitlement existing tetap utuh."
                : "Plan \"{$plan->name}\" diaktifkan kembali."
        );
    }

    public function destroy(Plan $plan)
    {
        $entitlementCount = $plan->entitlements()->count();
        $userCount = $plan->users()->count();

        if ($entitlementCount > 0 || $userCount > 0) {
            return redirect()->route('admin.plans.index')->with(
                'error',
                "Plan tidak dapat dihapus karena dipakai {$entitlementCount} entitlement dan {$userCount} akun sebagai default. Arsipkan plan untuk menghentikan penggunaan baru tanpa mengubah entitlement."
            );
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('success', 'Plan berhasil dihapus!');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $rules = [
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|alpha_dash|unique:plans,slug'.($ignoreId ? ','.$ignoreId : ''),
            'description' => 'nullable|string|max:500',
            'long_description' => 'nullable|string|max:5000',
            'price' => 'required|integer|min:0|max:1000000000',
            'currency' => 'required|in:IDR,USD',
            'billing_type' => 'required|in:per_event,one_time,recurring_monthly,credit',
            'status' => 'required|in:active,inactive,archived',
            'display_order' => 'nullable|integer|min:0|max:9999',
            'validity_type' => 'required|in:event_grace,fixed_days,perpetual',
            'validity_duration_days' => 'nullable|integer|min:1|max:3650|required_if:validity_type,fixed_days',
            'grace_period_hours' => 'nullable|integer|min:0|max:720',
            'allow_extension' => 'boolean',
            'post_event_access_duration_days' => 'nullable|integer|min:0|max:365|required_if:validity_type,event_grace',
        ];

        foreach (PlanLimits::KEYS as $key) {
            $rules[$key] = 'nullable|integer|min:0|max:1000000';
            $rules[$key.'_unlimited'] = 'boolean';
        }
        foreach (PlanFeatures::KEYS as $key) {
            $rules[$key] = 'boolean';
        }

        $data = $request->validate($rules);

        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['display_order'] = $data['display_order'] ?? 0;
        $data['allow_extension'] = $request->boolean('allow_extension');

        foreach (PlanLimits::KEYS as $key) {
            $data[$key] = $request->boolean($key.'_unlimited') ? null : ($data[$key] ?? null);
        }
        foreach (PlanFeatures::KEYS as $key) {
            $data[$key] = $request->boolean($key);
        }

        // max_guests legacy ikut disinkronkan dengan max_invitations agar accessor lama konsisten.
        $data['max_guests'] = $data['max_invitations'] === null ? 0 : max(1, (int) $data['max_invitations']);

        // Normalisasi nilai kosong input number.
        foreach (['validity_duration_days', 'grace_period_hours', 'post_event_access_duration_days'] as $key) {
            if (($data[$key] ?? '') === '' || $data[$key] === null) {
                $data[$key] = null;
            }
        }
        if ($data['validity_type'] === 'perpetual') {
            $data['validity_duration_days'] = null;
            $data['grace_period_hours'] = 0;
        }

        return $data;
    }
}
