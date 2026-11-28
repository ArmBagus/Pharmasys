<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FeatureService
{
    public static function getActiveFeatureKeys(?int $branchId = null): array
    {
        $branchId = $branchId ?? session('active_branch_id');

        if (!$branchId) {
            return ['core_operations', 'basic_dashboard'];
        }

        $subscription = DB::table('branch_subscriptions')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->first();

        if (!$subscription) {
            return ['core_operations', 'basic_dashboard'];
        }

        return DB::table('plan_features')
            ->join('features', 'plan_features.feature_id', '=', 'features.id')
            ->where('plan_features.subscription_plan_id', $subscription->subscription_plan_id)
            ->where('plan_features.is_enabled', 1)
            ->where('features.is_active', 1)
            ->pluck('features.feature_key')
            ->toArray();
    }

    public static function enabled(string $featureKey): bool
    {
        $activeFeatures = session('active_features');

        if (!is_array($activeFeatures)) {
            $activeFeatures = self::getActiveFeatureKeys();
            session(['active_features' => $activeFeatures]);
        }

        return in_array($featureKey, $activeFeatures, true);
    }

    public static function refreshSessionFeatures(?int $branchId = null): void
    {
        $branchId = $branchId ?? session('active_branch_id');

        $subscription = DB::table('branch_subscriptions')
            ->join('subscription_plans', 'branch_subscriptions.subscription_plan_id', '=', 'subscription_plans.id')
            ->where('branch_subscriptions.branch_id', $branchId)
            ->where('branch_subscriptions.status', 'active')
            ->select('subscription_plans.id', 'subscription_plans.plan_code', 'subscription_plans.plan_name')
            ->first();

        session([
            'active_plan_id'   => $subscription->id ?? 1,
            'active_plan_code' => $subscription->plan_code ?? 'basic',
            'active_plan_name' => $subscription->plan_name ?? 'Basic',
            'active_features'  => self::getActiveFeatureKeys($branchId),
        ]);
    }
}
