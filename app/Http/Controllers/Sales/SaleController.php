<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Branch;
use App\Models\Sale;
use App\Services\SalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(
        protected SalesService $salesService
    ) {}

    protected function resolveActiveBranch(Request $request): Branch
    {
        if ($request->filled('branch_id')) {
            session(['active_branch_id' => (int) $request->branch_id]);
        }

        $branchId = session('active_branch_id') ?? Auth::user()?->branch_id;

        return Branch::with('company')->find($branchId)
            ?? Branch::with('company')->where('is_active', true)->firstOrFail();
    }

    public function index(Request $request): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $branches = Branch::with('company')->where('is_active', true)->get();
        $dateCol = $this->salesService->getSaleDateColumn();

        $query = Sale::with(['cashier', 'items'])
            ->where('branch_id', $activeBranch->id)
            ->latest($dateCol)
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $invoiceCol = Schema::hasColumn('sales', 'invoice_number')
                ? 'invoice_number'
                : (Schema::hasColumn('sales', 'sale_number') ? 'sale_number' : 'id');

            $query->where(function ($q) use ($search, $invoiceCol) {
                $q->where($invoiceCol, 'like', "%{$search}%");
                if (Schema::hasColumn('sales', 'customer_name')) {
                    $q->orWhere('customer_name', 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && in_array($request->status, ['completed', 'voided'], true)) {
            $query->where('status', $request->status);
        }

        $sales = $query->paginate(12)->withQueryString();
        $incentive = $this->salesService->getIncentiveMetrics($activeBranch->id);

        $summary = [
            'today_revenue' => Sale::where('branch_id', $activeBranch->id)
                ->where('status', 'completed')
                ->whereDate($dateCol, now()->toDateString())
                ->sum('total_amount'),
            'today_count' => Sale::where('branch_id', $activeBranch->id)
                ->where('status', 'completed')
                ->whereDate($dateCol, now()->toDateString())
                ->count(),
            'voided_count' => Sale::where('branch_id', $activeBranch->id)
                ->where('status', 'voided')
                ->whereMonth($dateCol, now()->month)
                ->count(),
        ];

        return view('sales.index', compact(
            'sales',
            'activeBranch',
            'branches',
            'summary',
            'incentive'
        ));
    }

    public function create(Request $request): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $products = $this->salesService->getPosProducts($activeBranch->id, (int) $activeBranch->company_id);

        return view('sales.create', compact('activeBranch', 'products'));
    }

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        $activeBranch = $this->resolveActiveBranch($request);

        $sale = $this->salesService->createSale(
            $request->validated(),
            $activeBranch->id,
            (int) Auth::id(),
            $request->ip()
        );

        return redirect()
            ->route('sales.show', $sale->id)
            ->with('success', "Transaksi {$sale->receipt_number} berhasil diproses dengan alokasi batch FEFO otomatis.");
    }

    public function show(Request $request, Sale $sale): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $sale->load(['branch.company', 'cashier', 'voidedByUser', 'items.product', 'items.batch']);

        return view('sales.show', compact('sale', 'activeBranch'));
    }

    public function void(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'void_reason.required' => 'Alasan pembatalan transaksi (Void) wajib diisi untuk jejak audit.',
            'void_reason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $this->salesService->voidSale(
            $sale,
            $validated['void_reason'],
            (int) Auth::id(),
            $request->ip()
        );

        return redirect()
            ->route('sales.show', $sale->id)
            ->with('success', "Transaksi {$sale->receipt_number} berhasil di-VOID dan stok batch telah dikembalikan.");
    }

    public function incentives(Request $request): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $branches = Branch::with('company')->where('is_active', true)->get();
        $incentive = $this->salesService->getIncentiveMetrics($activeBranch->id);

        return view('sales.incentives', compact('activeBranch', 'branches', 'incentive'));
    }
}