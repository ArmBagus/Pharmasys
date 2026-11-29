<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseOrderRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchasingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected PurchasingService $purchasingService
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

        $query = PurchaseOrder::with(['supplier', 'creator'])
            ->withCount(['items as anomaly_items_count' => function ($q) {
                $q->where('has_price_alert', true);
            }])
            ->where('branch_id', $activeBranch->id)
            ->latest('po_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn ($sq) => $sq->where('supplier_name', 'like', "%{$search}%"));
            });
        }

        if ($request->boolean('anomaly_only')) {
            $query->whereHas('items', fn ($q) => $q->where('has_price_alert', true));
        }

        $purchaseOrders = $query->paginate(12)->withQueryString();

        $summary = [
            'total_invoices' => PurchaseOrder::where('branch_id', $activeBranch->id)->count(),
            'invoices_this_month' => PurchaseOrder::where('branch_id', $activeBranch->id)
                ->whereMonth('po_date', now()->month)
                ->whereYear('po_date', now()->year)
                ->count(),
            'total_spend_month' => PurchaseOrder::where('branch_id', $activeBranch->id)
                ->whereMonth('po_date', now()->month)
                ->whereYear('po_date', now()->year)
                ->sum('total_amount'),
            'anomaly_count' => PurchaseOrder::where('branch_id', $activeBranch->id)
                ->whereHas('items', fn ($q) => $q->where('has_price_alert', true))
                ->count(),
        ];

        return view('purchasing.index', compact(
            'purchaseOrders',
            'activeBranch',
            'branches',
            'summary'
        ));
    }

    public function create(Request $request): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $branches = Branch::with('company')->where('is_active', true)->get();
        $tolerancePct = $this->purchasingService->getTolerancePercentage($activeBranch->id);

        $suppliers = Supplier::where('company_id', $activeBranch->company_id)
            ->where('is_active', true)
            ->orderBy('supplier_name')
            ->get();

        $products = Product::with(['unitConversions', 'supplierProducts'])
            ->where('company_id', $activeBranch->company_id)
            ->where('is_active', true)
            ->orderByDesc('is_core_product')
            ->orderBy('product_name')
            ->get()
            ->map(function ($p) {
                $avgSupplierPrice = $p->supplierProducts->where('net_price', '>', 0)->avg('net_price');
                $p->baseline_price = $avgSupplierPrice ?: (float) $p->purchase_price;
                return $p;
            });

        return view('purchasing.create', compact(
            'activeBranch',
            'branches',
            'suppliers',
            'products',
            'tolerancePct'
        ));
    }

    public function store(StorePurchaseOrderRequest $request): RedirectResponse
    {
        $activeBranch = $this->resolveActiveBranch($request);

        $purchaseOrder = $this->purchasingService->createPurchaseOrder(
            $request->validated(),
            $activeBranch->id,
            (int) Auth::id(),
            $request->ip()
        );

        $anomalyCount = $purchaseOrder->items->where('has_price_alert', true)->count();
        $message = "Faktur pembelian {$purchaseOrder->po_number} berhasil disimpan dan stok batch cabang {$activeBranch->branch_name} telah diperbarui.";

        if ($anomalyCount > 0) {
            $message .= " PERHATIAN: Terdeteksi {$anomalyCount} item dengan selisih harga >= {$this->purchasingService->getTolerancePercentage($activeBranch->id)}%.";
        }

        return redirect()
            ->route('purchasing.show', $purchaseOrder->id)
            ->with('success', $message);
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $purchaseOrder->load(['branch.company', 'supplier', 'creator', 'items.product', 'items.batch']);
        $tolerancePct = $this->purchasingService->getTolerancePercentage($purchaseOrder->branch_id);

        return view('purchasing.show', compact('purchaseOrder', 'activeBranch', 'tolerancePct'));
    }
}