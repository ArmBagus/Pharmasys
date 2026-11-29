<?php

namespace App\Http\Controllers;

use App\Models\IncentiveRecord;
use App\Models\SalesTarget;
use App\Models\User;
use App\Services\IncentiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncentiveController extends Controller
{
    public function __construct(
        protected IncentiveService $incentiveService
    ) {}

    public function index(Request $request)
    {
        $periodMonth = $request->get('period_month', now()->format('Y-m'));
        $branchId    = $request->get('branch_id');

        // Query Target Penjualan
        $targetsQuery = SalesTarget::with(['user'])
            ->where('period_month', $periodMonth)
            ->orderByDesc('id');

        // Query Catatan Insentif
        $recordsQuery = IncentiveRecord::with(['user', 'salesTarget'])
            ->where('period_month', $periodMonth)
            ->orderByDesc('id');

        if ($branchId) {
            $targetsQuery->where('branch_id', $branchId);
            $recordsQuery->where('branch_id', $branchId);
        }

        $targets = $targetsQuery->get();
        $records = $recordsQuery->get();

        // Data cabang & user untuk filter + modal tambah target
        $branches = DB::table('branches')
    ->where('is_active', 1)
    ->get()
    ->map(function ($b) {
        $b->name = $b->name ?? $b->branch_name ?? $b->nama_cabang ?? ('Cabang #' . $b->id);
        return $b;
    })
    ->keyBy('id');
        $users    = User::where('is_active', 1)->orderBy('name')->get();

        // Ringkasan KPI
        $summary = [
            'total_target'    => $targets->sum('target_amount'),
            'total_achieved'  => $targets->sum('achieved_amount'),
            'pending_bonus'   => $records->where('status', 'pending')->sum('incentive_amount'),
            'approved_paid'   => $records->whereIn('status', ['approved', 'paid'])->sum('incentive_amount'),
        ];

        return view('incentives.index', compact(
            'targets',
            'records',
            'branches',
            'users',
            'periodMonth',
            'branchId',
            'summary'
        ));
    }

    public function storeTarget(Request $request)
    {
        $validated = $request->validate([
            'branch_id'     => ['required', 'integer', 'exists:branches,id'],
            'user_id'       => ['nullable', 'integer', 'exists:users,id'],
            'period_month'  => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'target_amount' => ['required', 'numeric', 'min:1'],
            'bonus_pct'     => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $target = SalesTarget::create([
            'branch_id'       => $validated['branch_id'],
            'user_id'         => $validated['user_id'] ?: null,
            'period_month'    => $validated['period_month'],
            'target_amount'   => $validated['target_amount'],
            'achieved_amount' => 0,
            'bonus_pct'       => $validated['bonus_pct'],
            'status'          => 'active',
        ]);

        // Langsung hitung capaian dari data sales yang sudah ada
        $this->incentiveService->recalculateTarget($target);

        return redirect()
            ->route('incentives.index', ['period_month' => $validated['period_month']])
            ->with('success', 'Target penjualan berhasil ditambahkan dan capaian telah dihitung.');
    }

    public function recalculate(SalesTarget $target)
    {
        $this->incentiveService->recalculateTarget($target);

        return back()->with('success', 'Capaian penjualan dan estimasi insentif berhasil diperbarui.');
    }

    public function destroyTarget(SalesTarget $target)
    {
        $target->delete();

        return back()->with('success', 'Target penjualan berhasil dihapus.');
    }

    public function updateStatus(Request $request, IncentiveRecord $record)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,paid'],
        ]);

        $record->update(['status' => $validated['status']]);

        return back()->with('success', 'Status insentif berhasil diperbarui menjadi ' . strtoupper($validated['status']) . '.');
    }
}