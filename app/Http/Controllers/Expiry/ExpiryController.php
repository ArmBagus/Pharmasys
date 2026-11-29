<?php

namespace App\Http\Controllers\Expiry;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpiryController extends Controller
{
    public function index(Request $request)
    {
        $branchId = session('active_branch_id', 1);
        $filterStatus = $request->query('status', 'all'); // all, expired, critical, warning, safe

        // Ambil ambang batas hari peringatan dari branch_settings (default: 30 hari kritis, 90 hari waspada)
        $criticalDays = (int) (DB::table('branch_settings')
            ->where('branch_id', $branchId)
            ->where('setting_key', 'expiry_critical_days')
            ->value('setting_value') ?? 30);

        $warningDays = (int) (DB::table('branch_settings')
            ->where('branch_id', $branchId)
            ->where('setting_key', 'expiry_warning_days')
            ->value('setting_value') ?? 90);

        $today = now()->startOfDay();

        // Ambil semua batch yang masih memiliki stok atau berstatus expired/quarantined
        $allBatches = DB::table('product_batches')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('product_batches.branch_id', $branchId)
            ->where(function ($q) {
                $q->where('product_batches.quantity_remaining', '>', 0)
                  ->orWhereIn('product_batches.status', ['expired', 'quarantined']);
            })
            ->select(
                'product_batches.*',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.drug_class',
                'categories.category_name'
            )
            ->orderBy('product_batches.expiry_date', 'asc')
            ->get()
            ->map(function ($batch) use ($today, $criticalDays, $warningDays) {
                $expDate = \Carbon\Carbon::parse($batch->expiry_date)->startOfDay();
                $daysLeft = $today->diffInDays($expDate, false);
                $batch->days_left = $daysLeft;
                $batch->potential_loss = $batch->quantity_remaining * $batch->purchase_price;

                if ($batch->status === 'quarantined') {
                    $batch->expiry_category = 'quarantined';
                } elseif ($daysLeft < 0 || $batch->status === 'expired') {
                    $batch->expiry_category = 'expired';
                } elseif ($daysLeft <= $criticalDays) {
                    $batch->expiry_category = 'critical';
                } elseif ($daysLeft <= $warningDays) {
                    $batch->expiry_category = 'warning';
                } else {
                    $batch->expiry_category = 'safe';
                }

                return $batch;
            });

        // Statistik KPI Ringkasan
        $expiredCount     = $allBatches->where('expiry_category', 'expired')->count();
        $criticalCount    = $allBatches->where('expiry_category', 'critical')->count();
        $warningCount     = $allBatches->where('expiry_category', 'warning')->count();
        $atRiskValue      = $allBatches->whereIn('expiry_category', ['expired', 'critical'])->sum('potential_loss');

        // Filter daftar sesuai tab yang dipilih user
        $batches = $filterStatus === 'all'
            ? $allBatches
            : $allBatches->where('expiry_category', $filterStatus);

        // Sinkronisasi notifikasi otomatis untuk batch expired/kritis
        $this->syncExpiryNotifications($allBatches, $branchId);

        return view('expiry.index', compact(
            'batches',
            'filterStatus',
            'criticalDays',
            'warningDays',
            'expiredCount',
            'criticalCount',
            'warningCount',
            'atRiskValue'
        ));
    }

    /**
     * Tindakan Karantina / Pemusnahan (Write-off) Batch Kedaluwarsa
     */
    public function disposeBatch(Request $request, int $id)
    {
        $branchId = session('active_branch_id', 1);

        $validated = $request->validate([
            'action_type' => ['required', 'in:quarantine,write_off'],
            'notes'       => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($id, $branchId, $validated) {
            $batch = DB::table('product_batches')
                ->where('id', $id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->first();

            if (!$batch) {
                throw new \RuntimeException('Batch produk tidak ditemukan.');
            }

            if ($validated['action_type'] === 'quarantine') {
                // Tandai status batch menjadi quarantined agar tidak terjual di POS
                DB::table('product_batches')->where('id', $batch->id)->update([
                    'status'     => 'quarantined',
                    'updated_at' => now(),
                ]);
            } else {
                // Write-off / Pemusnahan: nol-kan sisa stok & catat ke kartu stok (stock_movements)
                $qtyDisposed = $batch->quantity_remaining;

                DB::table('product_batches')->where('id', $batch->id)->update([
                    'quantity_remaining' => 0,
                    'status'             => 'expired',
                    'updated_at'         => now(),
                ]);

                if ($qtyDisposed > 0) {
                    DB::table('stock_movements')->insert([
                        'branch_id'      => $branchId,
                        'product_id'     => $batch->product_id,
                        'batch_id'       => $batch->id,
                        'created_by'     => Auth::id(),
                        'movement_type'  => 'expired_out',
                        'reference_type' => 'expiry_disposal',
                        'reference_id'   => $batch->id,
                        'quantity'       => $qtyDisposed,
                        'balance_after'  => 0,
                        'description'    => $validated['notes'] ?? 'Pemusnahan / write-off obat kedaluwarsa (Batch #' . $batch->batch_number . ')',
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }
            }
        });

        $msg = $validated['action_type'] === 'quarantine'
            ? 'Batch berhasil dipindahkan ke status Karantina.'
            : 'Batch kedaluwarsa berhasil dimusnahkan (Write-off) dan stok telah disesuaikan.';

        return back()->with('success', $msg);
    }

    /**
     * Kirim Notifikasi Idempotent jika ada batch kedaluwarsa / kritis
     */
    private function syncExpiryNotifications($batches, int $branchId): void
    {
        if (!FeatureService::enabled('expiry_monitoring')) {
            return;
        }

        $alertBatches = $batches->whereIn('expiry_category', ['expired', 'critical'])->take(5);

        foreach ($alertBatches as $b) {
            $eventKey = 'expiry_alert_' . $branchId . '_' . $b->id . '_' . now()->format('Ymd');
            $exists = DB::table('notification_events')->where('event_key', $eventKey)->exists();

            if (!$exists) {
                $isExp = $b->days_left < 0;
                $title = $isExp
                    ? "Obat Kedaluwarsa: {$b->product_name}"
                    : "Mendekati Kedaluwarsa (H-{$b->days_left}): {$b->product_name}";

                $message = $isExp
                    ? "Batch #{$b->batch_number} ({$b->quantity_remaining} {$b->unit}) telah melewati tanggal kedaluwarsa ({$b->expiry_date}). Segera karantina atau musnahkan."
                    : "Batch #{$b->batch_number} ({$b->quantity_remaining} {$b->unit}) akan kedaluwarsa dalam {$b->days_left} hari ({$b->expiry_date}). Prioritaskan FEFO.";

                $eventId = DB::table('notification_events')->insertGetId([
                    'event_key'      => $eventKey,
                    'event_type'     => 'expiry_alert',
                    'reference_type' => 'product_batches',
                    'reference_id'   => $b->id,
                    'branch_id'      => $branchId,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                DB::table('notifications')->insert([
                    'notification_event_id' => $eventId,
                    'branch_id'             => $branchId,
                    'user_id'               => Auth::id(),
                    'notification_type'     => 'expiry_alert',
                    'title'                 => $title,
                    'message'               => $message,
                    'reference_type'        => 'product_batches',
                    'reference_id'          => $b->id,
                    'link_url'              => route('expiry.index'),
                    'is_read'               => 0,
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ]);
            }
        }
    }
}