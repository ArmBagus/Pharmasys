<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $branchId = session('active_branch_id', 1);

        $plans = DB::table('subscription_plans')->where('is_active', 1)->get();
        $activeSubscription = DB::table('branch_subscriptions')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->first();

        $activePlanId = $activeSubscription->subscription_plan_id ?? 1;

        $features = DB::table('features')
            ->leftJoin('plan_features', function ($join) use ($activePlanId) {
                $join->on('features.id', '=', 'plan_features.feature_id')
                    ->where('plan_features.subscription_plan_id', '=', $activePlanId);
            })
            ->select(
                'features.id',
                'features.feature_key',
                'features.feature_name',
                'features.description',
                DB::raw('COALESCE(plan_features.is_enabled, 0) as is_enabled')
            )
            ->orderBy('features.id')
            ->get();

        $branchSettings = DB::table('branch_settings')
            ->where('branch_id', $branchId)
            ->pluck('setting_value', 'setting_key');

        return view('settings.index', compact('plans', 'activePlanId', 'features', 'branchSettings'));
    }

    public function switchPlan(Request $request)
    {
        $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $branchId = session('active_branch_id', 1);

        $existing = DB::table('branch_subscriptions')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->first();

        if ($existing) {
            DB::table('branch_subscriptions')
                ->where('id', $existing->id)
                ->update([
                    'subscription_plan_id' => $request->subscription_plan_id,
                    'updated_at'           => now(),
                ]);
        } else {
            DB::table('branch_subscriptions')->insert([
                'branch_id'            => $branchId,
                'subscription_plan_id' => $request->subscription_plan_id,
                'status'               => 'active',
                'started_at'           => now()->toDateString(),
                'expires_at'             => now()->addDays(30)->toDateString(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);
        }

        FeatureService::refreshSessionFeatures($branchId);

        return back()->with('success', 'Paket langganan berhasil diubah ke ' . session('active_plan_name') . '!');
    }

    public function toggleFeature(Request $request)
    {
        $request->validate([
            'feature_id' => ['required', 'exists:features,id'],
        ]);

        $branchId = session('active_branch_id', 1);

        $activeSubscription = DB::table('branch_subscriptions')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->first();

        $activePlanId = $activeSubscription->subscription_plan_id ?? session('active_plan_id', 1);

        $existing = DB::table('plan_features')
            ->where('subscription_plan_id', $activePlanId)
            ->where('feature_id', $request->feature_id)
            ->first();

        if ($existing) {
            DB::table('plan_features')
                ->where('id', $existing->id)
                ->update(['is_enabled' => $existing->is_enabled ? 0 : 1]);
        } else {
            DB::table('plan_features')->insert([
                'subscription_plan_id' => $activePlanId,
                'feature_id'           => $request->feature_id,
                'is_enabled'           => 1,
            ]);
        }

        FeatureService::refreshSessionFeatures($branchId);

        return back()->with('success', 'Status toggle fitur berhasil diperbarui!');
    }

    public function switchBranch(Request $request)
    {
        $user = Auth::user();

        if ($user->branch_id !== null) {
            return back()->with('error', 'Akun Anda terkunci pada cabang ' . session('active_branch_name'));
        }

        $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $branch = DB::table('branches')->where('id', $request->branch_id)->first();

        session([
            'active_company_id'  => $branch->company_id,
            'active_branch_id'   => $branch->id,
            'active_branch_name' => $branch->branch_name,
        ]);

        FeatureService::refreshSessionFeatures($branch->id);

        return back()->with('success', 'Berhasil beralih ke cabang: ' . $branch->branch_name);
    }

    public function updateBranchSettings(Request $request)
    {
        $branchId = session('active_branch_id', 1);
        $keys = ['price_diff_tolerance_pct', 'expiry_reminder_primary_days', 'expiry_reminder_secondary_days'];

        foreach ($keys as $key) {
            if ($request->filled($key)) {
                DB::table('branch_settings')->updateOrInsert(
                    ['branch_id' => $branchId, 'setting_key' => $key],
                    ['setting_value' => $request->input($key), 'updated_at' => now()]
                );
            }
        }

        return back()->with('success', 'Parameter operasional cabang berhasil disimpan!');
    }
}
