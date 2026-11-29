<?php

namespace App\Services;

use App\Models\IncentiveRecord;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IncentiveService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Hitung ulang capaian penjualan & insentif untuk satu SalesTarget.
     */
    public function recalculateTarget(SalesTarget $target): SalesTarget
    {
        return DB::transaction(function () use ($target) {
            [$year, $month] = explode('-', $target->period_month);

            // 1. Hitung total penjualan completed pada bulan & cabang terkait
            $salesQuery = DB::table('sales')
                ->where('branch_id', $target->branch_id)
                ->where('status', 'completed')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month);

            if ($target->user_id) {
                $salesQuery->where('cashier_id', $target->user_id);
            }

            $achievedAmount = (float) $salesQuery->sum('total_amount');

            $target->update([
                'achieved_amount' => $achievedAmount,
                'status' => ($target->target_amount > 0 && $achievedAmount >= $target->target_amount)
                    ? 'completed'
                    : $target->status,
            ]);

            // 2. Hitung insentif jika target tercapai (>= 100%) dan bonus_pct > 0
            $isAchieved = $target->target_amount > 0 && $achievedAmount >= $target->target_amount;

            if ($isAchieved && $target->bonus_pct > 0) {
                $recipients = $target->user_id
                    ? [$target->user_id]
                    : User::where('branch_id', $target->branch_id)->where('is_active', true)->pluck('id')->toArray();

                $totalBonus = round($achievedAmount * ($target->bonus_pct / 100), 2);
                $perUserBonus = count($recipients) > 0
                    ? round($totalBonus / count($recipients), 2)
                    : 0;

                foreach ($recipients as $userId) {
                    $record = IncentiveRecord::updateOrCreate(
                        [
                            'sales_target_id' => $target->id,
                            'user_id'         => $userId,
                        ],
                        [
                            'branch_id'        => $target->branch_id,
                            'period_month'     => $target->period_month,
                            'sales_achieved'   => $achievedAmount,
                            'incentive_amount' => $perUserBonus,
                        ]
                    );

                    // Kirim notifikasi otomatis (anti-duplikat)
                    $this->notificationService->dispatchOnce(
                        [
                            'event_key'      => "incentive_achieved_{$target->id}_{$userId}",
                            'event_type'     => 'incentive_achieved',
                            'reference_type' => 'incentive_record',
                            'reference_id'   => $record->id,
                            'branch_id'      => $target->branch_id,
                        ],
                        [$userId],
                        [
                            'notification_type' => 'success',
                            'title'             => 'Target Penjualan Tercapai!',
                            'message'           => "Selamat! Target periode {$target->period_month} tercapai. Estimasi insentif Anda: Rp " . number_format($perUserBonus, 0, ',', '.'),
                            'link_url'          => route('incentives.index'),
                        ]
                    );
                }
            }

            return $target->fresh();
        });
    }
}