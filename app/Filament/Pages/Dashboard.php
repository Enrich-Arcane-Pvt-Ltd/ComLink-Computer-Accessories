<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\GrnItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected static string $view = 'filament.pages.dashboard';

    /**
     * Profit & Loss Interactive Filter Properties
     */
    public ?int $profitLossCategory = null;

    public ?int $profitLossSubCategory = null;

    public ?int $profitLossProduct = null;

    public string $profitLossScope = 'all';

    public string $profitLossPeriod = 'all';

    public ?string $profitLossStartDate = null;

    public ?string $profitLossEndDate = null;

    /**
     * Livewire hooks when filters change
     */
    public function updatedProfitLossCategory(): void
    {
        $this->profitLossSubCategory = null;
        $this->profitLossProduct = null;
    }

    public function updatedProfitLossSubCategory(): void
    {
        $this->profitLossProduct = null;
    }

    public function updatedProfitLossScope(): void
    {
        $this->profitLossProduct = null;
    }

    public function updatedProfitLossPeriod(): void
    {
        if ($this->profitLossPeriod !== 'custom') {
            $this->profitLossStartDate = null;
            $this->profitLossEndDate = null;
        } else {
            if (! $this->profitLossStartDate) {
                $this->profitLossStartDate = now()->subDays(30)->format('Y-m-d');
            }
            if (! $this->profitLossEndDate) {
                $this->profitLossEndDate = now()->format('Y-m-d');
            }
        }
    }

    public function resetProfitLossFilters(): void
    {
        $this->profitLossCategory = null;
        $this->profitLossSubCategory = null;
        $this->profitLossProduct = null;
        $this->profitLossScope = 'all';
        $this->profitLossPeriod = 'all';
        $this->profitLossStartDate = null;
        $this->profitLossEndDate = null;
    }

    /**
     * Disable default Filament widgets so only our custom dashboard is displayed.
     */
    public function getWidgets(): array
    {
        return [];
    }

    /**
     * Pass computed metrics, chart series, action links, and recent records to the view.
     */
    protected function getViewData(): array
    {
        $baseline = \Illuminate\Support\Facades\Cache::remember('admin_dashboard_baseline', 120, function () {
            $baselineProfitLoss = app(\App\Services\ProfitLossAnalysisService::class)->calculate();

            $paidCodQuery = Order::where('payment_status', 'Paid')
                ->where(function ($q) {
                    $q->where('payment_method', 'like', '%Cash on Delivery%')
                        ->orWhere('payment_method', 'COD');
                });
            $codSales = max(0.0, (float) (clone $paidCodQuery)->sum(DB::raw('total_amount - COALESCE(refunded_amount, 0)')));

            $pendingCodQuery = Order::where('payment_status', '!=', 'Paid')
                ->where('status', '!=', 'Cancelled')
                ->where(function ($q) {
                    $q->where('payment_method', 'like', '%Cash on Delivery%')
                        ->orWhere('payment_method', 'COD');
                });
            $pendingCodSales = max(0.0, (float) (clone $pendingCodQuery)->sum(DB::raw('GREATEST(0, total_amount - COALESCE(refunded_amount, 0))')));
            $pendingCodCount = (clone $pendingCodQuery)->count();

            $paidOnlineQuery = Order::where('payment_status', 'Paid')
                ->where('payment_method', 'not like', '%Cash on Delivery%')
                ->where('payment_method', '!=', 'COD');
            $onlineSales = max(0.0, (float) (clone $paidOnlineQuery)->sum(DB::raw('total_amount - COALESCE(refunded_amount, 0)')));

            $latestProcessingOrder = Order::where('status', 'Processing')
                ->latest('id')
                ->first(['id', 'order_number', 'customer_name', 'total_amount', 'payment_method']);

            return [
                'categoriesCount' => Category::whereNull('parent_id')->count(),
                'subCategoriesCount' => Category::whereNotNull('parent_id')->count(),
                'productsCount' => Product::count(),
                'baselineProfitLoss' => $baselineProfitLoss,
                'ordersCount' => Order::count(),
                'paidOrdersCount' => Order::where('payment_status', 'Paid')->count(),
                'pendingOrdersCount' => Order::where('payment_status', '!=', 'Paid')->count(),
                'processingOrdersCount' => Order::where('status', 'Processing')->count(),
                'todayOrdersCount' => Order::whereDate('created_at', today())->count(),
                'latestProcessingOrder' => $latestProcessingOrder ? [
                    'order_number' => $latestProcessingOrder->order_number,
                    'customer_name' => $latestProcessingOrder->customer_name,
                    'total_amount' => (float) $latestProcessingOrder->total_amount,
                ] : null,
                'pendingRefundsCount' => \App\Models\CustomerReturn::where('status', 'pending')->count(),
                'pendingInquiriesCount' => \App\Models\ContactInquiry::where('status', 'pending')->count(),
                'delayedDispatchCount' => Order::whereIn('status', ['Processing', 'Packaging'])
                    ->where('created_at', '<=', now()->subHours(24))
                    ->count(),
                'onlineSales' => $onlineSales,
                'codSales' => $codSales,
                'pendingCodSales' => $pendingCodSales,
                'pendingCodCount' => $pendingCodCount,
            ];
        });

        // 1. Metric Card 1: Our Store
        $categoriesCount = $baseline['categoriesCount'];
        $subCategoriesCount = $baseline['subCategoriesCount'];
        $productsCount = $baseline['productsCount'];

        // Financial Baseline: All-time Store-Wide Metrics from ProfitLossAnalysisService
        $baselineProfitLoss = $baseline['baselineProfitLoss'];
        $totalSales = (float) $baselineProfitLoss['summary']['gained_income'];
        $totalRevenue = $totalSales;
        $cogs = (float) $baselineProfitLoss['summary']['cogs'];
        $netProfit = (float) $baselineProfitLoss['summary']['net_profit'];
        $profitMargin = (float) $baselineProfitLoss['summary']['profit_margin'];
        $isProfitable = (bool) $baselineProfitLoss['summary']['is_profitable'];
        $totalExpenses = (float) $baselineProfitLoss['summary']['total_grn_value'];

        // 3. Metric Card 3: Orders Count
        $ordersCount = $baseline['ordersCount'];
        $paidOrdersCount = $baseline['paidOrdersCount'];
        $pendingOrdersCount = $baseline['pendingOrdersCount'];

        $paidOrderItems = OrderItem::with(['product.categories.parent', 'order'])
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
            ->get();

        // 7. Monthly Data for Charts (Last 6 Months)
        $monthlyLabels = [];
        $monthlyExpenses = [];
        $monthlyIncomes = [];
        $monthlySales = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $start = $monthDate->copy()->startOfMonth();
            $end = $monthDate->copy()->endOfMonth();
            $label = $monthDate->format('M Y');

            $monthlyLabels[] = $label;

            // Monthly stock expense from GRNs minus supplier return credits
            $grossExpense = (float) GrnItem::whereBetween('created_at', [$start, $end])
                ->sum(DB::raw('product_quantity * price_per_unit'));
            $supplierCredit = (float) \App\Models\SupplierReturn::where('status', 'credited')
                ->whereBetween('resolved_at', [$start, $end])
                ->sum('credit_amount');
            $expense = max(0.0, $grossExpense - $supplierCredit);
            $monthlyExpenses[] = round($expense, 2);

            // Monthly sales income from paid orders minus approved refunds
            $grossIncome = (float) Order::where('payment_status', 'Paid')
                ->whereBetween('created_at', [$start, $end])
                ->sum('total_amount');
            $refunds = (float) \App\Models\CustomerReturn::where('status', 'approved')
                ->whereBetween(DB::raw('COALESCE(refunded_at, created_at)'), [$start, $end])
                ->sum('refund_amount');
            $income = max(0.0, $grossIncome - $refunds);
            $monthlyIncomes[] = round($income, 2);
            $monthlySales[] = round($income, 2);
        }

        // 8. Category-Wise Selling Percentages for Donut / Pie Chart (Matching CategoryResource)
        $categorySales = [];
        foreach ($paidOrderItems as $item) {
            $catName = null;

            // 1. Check loaded product relations for Main Category (parent_id IS NULL)
            if ($item->product) {
                $main = $item->product->categories->firstWhere('parent_id', null);
                if ($main) {
                    $catName = $main->name;
                } else {
                    $first = $item->product->categories->first();
                    $catName = $first?->parent?->name ?: $first?->name;
                }
            }

            // 2. Lookup product by product_id if relation not resolved
            if (empty($catName) && ! empty($item->product_id)) {
                $p = Product::with('categories.parent')->find($item->product_id);
                $main = $p?->categories->firstWhere('parent_id', null);
                $catName = $main?->name ?: ($p?->categories->first()?->parent?->name ?: $p?->categories->first()?->name);
            }

            // 3. Lookup product by product_name
            if (empty($catName) && ! empty($item->product_name)) {
                $p = Product::with('categories.parent')->where('name', $item->product_name)->first();
                $main = $p?->categories->firstWhere('parent_id', null);
                $catName = $main?->name ?: ($p?->categories->first()?->parent?->name ?: $p?->categories->first()?->name);
            }

            // 4. Use category_name stored if valid and not legacy generic 'Hardware'
            if (empty($catName) && ! empty($item->category_name) && strcasecmp(trim($item->category_name), 'Hardware') !== 0) {
                $catName = trim($item->category_name);
            }

            // 5. Intelligent keyword fallback matching main categories in CategoryResource
            if (empty($catName)) {
                $pName = strtolower((string) $item->product_name);
                if (str_contains($pName, 'laptop') || str_contains($pName, 'bravo') || str_contains($pName, 'thinkpad') || str_contains($pName, 'al15')) {
                    $catName = 'Laptops';
                } elseif (str_contains($pName, 'camera') || str_contains($pName, 'cctv') || str_contains($pName, 'gncc')) {
                    $catName = 'Cameras';
                } elseif (str_contains($pName, 'mouse') || str_contains($pName, 'keyboard') || str_contains($pName, 'headset') || str_contains($pName, 'speaker')) {
                    $catName = 'Peripherals';
                } elseif (str_contains($pName, 'ryzen') || str_contains($pName, 'intel') || str_contains($pName, 'processor') || str_contains($pName, 'core')) {
                    $catName = 'PC Components';
                } else {
                    $catName = 'Accessories';
                }
            }

            if (! isset($categorySales[$catName])) {
                $categorySales[$catName] = 0.0;
            }
            $categorySales[$catName] += (float) ($item->total_price ?: ($item->quantity * $item->unit_price));
        }

        // If no paid order item category sales yet, fallback to product counts per category
        if (empty($categorySales)) {
            $topCats = Category::whereNull('parent_id')->withCount('products')->get();
            foreach ($topCats as $cat) {
                if ($cat->products_count > 0) {
                    $categorySales[$cat->name] = $cat->products_count;
                }
            }
        }

        // Prepare chart slices and percentages
        $catLabels = [];
        $catValues = [];
        $catPercentages = [];
        $totalCatAmount = array_sum($categorySales);

        arsort($categorySales);
        $topCategorySales = array_slice($categorySales, 0, 6, true);
        if (count($categorySales) > 6) {
            $otherSum = array_sum(array_slice($categorySales, 6));
            $topCategorySales['Other'] = $otherSum;
        }

        foreach ($topCategorySales as $name => $val) {
            $catLabels[] = $name;
            $catValues[] = round($val, 2);
            $pct = $totalCatAmount > 0 ? round(($val / $totalCatAmount) * 100, 1) : 0;
            $catPercentages[] = $pct;
        }

        // 9. Latest 6 Products with Category & Subcategory relationships
        $latestProducts = Product::with(['categories.parent', 'supplier'])
            ->latest('id')
            ->take(6)
            ->get();

        // 10. Latest 6 Orders
        $latestOrders = Order::with(['items', 'user'])
            ->latest('id')
            ->take(6)
            ->get();

        // 11. Sales Analyzer Data (Key insights, top-selling items, and fulfillment pipeline)
        $avgOrderValue = $paidOrdersCount > 0 ? round($totalSales / $paidOrdersCount, 2) : 0.0;
        $highestOrder = Order::where('payment_status', 'Paid')->orderByDesc('total_amount')->first();
        $totalPaidUnits = (int) OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))->sum('quantity');
        $todaySales = (float) Order::where('payment_status', 'Paid')->whereDate('created_at', Carbon::today())->sum('total_amount');
        $thisMonthSales = (float) Order::where('payment_status', 'Paid')->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->sum('total_amount');
        $paymentSuccessRate = $ordersCount > 0 ? round(($paidOrdersCount / $ordersCount) * 100, 1) : 100.0;

        // Top 5 Selling Products by revenue
        $topSellingRaw = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
            ->select(
                'product_name',
                'product_image',
                'category_name',
                DB::raw('SUM(quantity) as total_sold'),
                DB::raw('SUM(total_price) as total_revenue'),
                DB::raw('AVG(unit_price) as avg_price')
            )
            ->groupBy('product_name', 'product_image', 'category_name')
            ->orderByDesc('total_revenue')
            ->take(5)
            ->get();

        $topSellingProducts = $topSellingRaw->map(function ($row) use ($totalSales) {
            $rev = (float) $row->total_revenue;
            $pct = $totalSales > 0 ? round(($rev / $totalSales) * 100, 1) : 0;
            return [
                'name' => $row->product_name,
                'image' => $row->product_image ?: '/images/placeholder.png',
                'category' => $row->category_name ?: 'Accessories',
                'units' => (int) $row->total_sold,
                'revenue' => $rev,
                'percentage' => $pct,
                'avg_price' => (float) $row->avg_price,
            ];
        })->values()->all();

        // Fulfillment stages breakdown
        $pipelineStages = ['Processing', 'Packaging', 'Shipping', 'Delivered'];
        $salesPipeline = [];
        foreach ($pipelineStages as $stage) {
            $stageOrders = Order::where('payment_status', 'Paid')->where('status', $stage);
            $stageCount = $stageOrders->count();
            $stageAmount = (float) $stageOrders->sum('total_amount');
            $salesPipeline[] = [
                'stage' => $stage,
                'count' => $stageCount,
                'amount' => $stageAmount,
                'percentage' => $totalSales > 0 ? round(($stageAmount / $totalSales) * 100, 1) : 0,
            ];
        }

        $salesAnalyzer = [
            'totalSales' => $totalSales,
            'paidOrdersCount' => $paidOrdersCount,
            'avgOrderValue' => $avgOrderValue,
            'highestOrderAmount' => $highestOrder ? (float) $highestOrder->total_amount : 0.0,
            'highestOrderNumber' => $highestOrder ? $highestOrder->order_number : 'N/A',
            'totalPaidUnits' => $totalPaidUnits,
            'todaySales' => $todaySales,
            'thisMonthSales' => $thisMonthSales,
            'paymentSuccessRate' => $paymentSuccessRate,
            'topSellingProducts' => $topSellingProducts,
            'salesPipeline' => $salesPipeline,
            'salesInfoUrl' => url('/admin/sales-section/sales-info'),
        ];

        // 12. Top Low 6 Current Inventory Stock Products
        $grnSums = GrnItem::groupBy('product_code')
            ->selectRaw('product_code, SUM(product_quantity) as total_qty')
            ->pluck('total_qty', 'product_code')
            ->all();

        $soldItems = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
            ->select('product_id', 'product_name', 'quantity')
            ->get();

        $soldByProductId = [];
        $soldByProductName = [];
        foreach ($soldItems as $item) {
            if ($item->product_id) {
                $soldByProductId[$item->product_id] = ($soldByProductId[$item->product_id] ?? 0) + (int) $item->quantity;
            }
            if ($item->product_name) {
                $soldByProductName[$item->product_name] = ($soldByProductName[$item->product_name] ?? 0) + (int) $item->quantity;
            }
        }

        $allProducts = Product::with(['supplier', 'brand', 'variants', 'categories.parent'])->get();

        $outOfStockCount = 0;
        $lowStockCount = 0;
        $inStockCount = 0;

        foreach ($allProducts as $product) {
            $fullCount = 0;
            if ($product->product_code && isset($grnSums[$product->product_code])) {
                $fullCount = (int) $grnSums[$product->product_code];
            } else {
                $fullCount = (int) ($product->inventory_stock ?? 0);
            }

            $soldCount = 0;
            if (isset($soldByProductId[$product->id])) {
                $soldCount = (int) $soldByProductId[$product->id];
            } elseif ($product->product_code && isset($soldByProductName[$product->name])) {
                $soldCount = (int) $soldByProductName[$product->name];
            }

            $currentStock = max(0, $fullCount - $soldCount);

            $product->computed_inventory_full_count = $fullCount;
            $product->computed_sold_count = $soldCount;
            $product->computed_current_stock = $currentStock;

            if ($currentStock === 0) {
                $outOfStockCount++;
            } elseif ($currentStock <= 5) {
                $lowStockCount++;
            } else {
                $inStockCount++;
            }
        }

        $topLowStockProducts = $allProducts->sortBy(function ($product) {
            return $product->computed_current_stock;
        })->take(6)->values();

        // Profit & Loss Analysis Section (Interactive with Category, Subcategory, Product, Scope, and Time Period)
        $profitLossAnalysis = app(\App\Services\ProfitLossAnalysisService::class)->calculate(
            $this->profitLossCategory ? (int) $this->profitLossCategory : null,
            $this->profitLossSubCategory ? (int) $this->profitLossSubCategory : null,
            $this->profitLossProduct ? (int) $this->profitLossProduct : null,
            $this->profitLossPeriod ?? 'all',
            $this->profitLossStartDate,
            $this->profitLossEndDate,
            $this->profitLossScope ?? 'all'
        );

        $plCategories = Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name']);

        if ($this->profitLossCategory) {
            $plSubCategories = Category::where('parent_id', $this->profitLossCategory)->orderBy('name')->get(['id', 'name']);
        } else {
            $plSubCategories = Category::whereNotNull('parent_id')->orderBy('name')->get(['id', 'name']);
        }

        $plProductsQuery = Product::query()->orderBy('name');
        if ($this->profitLossSubCategory) {
            $plProductsQuery->whereHas('categories', fn ($q) => $q->where('categories.id', $this->profitLossSubCategory));
        } elseif ($this->profitLossCategory) {
            $childCatIds = Category::where('parent_id', $this->profitLossCategory)->pluck('id')->toArray();
            $allowedCatIds = array_merge([$this->profitLossCategory], $childCatIds);
            $plProductsQuery->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $allowedCatIds));
        }

        if ($this->profitLossScope === 'sold') {
            $soldProductIds = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
                ->pluck('product_id')
                ->filter()
                ->unique();
            $soldProductNames = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
                ->whereNull('product_id')
                ->pluck('product_name')
                ->filter()
                ->unique();

            $plProductsQuery->where(function ($q) use ($soldProductIds, $soldProductNames) {
                $q->whereIn('id', $soldProductIds)
                  ->orWhereIn('name', $soldProductNames);
            });
        } elseif ($this->profitLossScope === 'unsold') {
            $soldProductIds = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
                ->pluck('product_id')
                ->filter()
                ->unique();
            $soldProductNames = OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', 'Paid'))
                ->whereNull('product_id')
                ->pluck('product_name')
                ->filter()
                ->unique();

            $plProductsQuery->whereNotIn('id', $soldProductIds)
                ->whereNotIn('name', $soldProductNames);
        }

        $plProducts = $plProductsQuery->get(['id', 'name', 'product_code']);

        $reportQueryParams = array_filter([
            'category_id' => $this->profitLossCategory,
            'subcategory_id' => $this->profitLossSubCategory,
            'product_id' => $this->profitLossProduct,
            'scope' => $this->profitLossScope !== 'all' ? $this->profitLossScope : null,
            'period' => $this->profitLossPeriod !== 'all' ? $this->profitLossPeriod : null,
            'start_date' => $this->profitLossStartDate,
            'end_date' => $this->profitLossEndDate,
        ]);
        $profitLossPdfUrl = route('admin.profit-loss.pdf', $reportQueryParams);
        $profitLossPrintUrl = route('admin.profit-loss.print', $reportQueryParams);

        return [
            // Store Metrics
            'categoriesCount' => $categoriesCount,
            'subCategoriesCount' => $subCategoriesCount,
            'productsCount' => $productsCount,
            'totalSales' => $totalSales,
            'ordersCount' => $ordersCount,
            'paidOrdersCount' => $paidOrdersCount,
            'pendingOrdersCount' => $pendingOrdersCount,
            'totalExpenses' => $totalExpenses,
            'totalRevenue' => $totalRevenue,
            'cogs' => $cogs,
            'netProfit' => $netProfit,
            'profitMargin' => $profitMargin,
            'isProfitable' => $netProfit >= 0,

            // Chart Data
            'chartOne' => [
                'labels' => $monthlyLabels,
                'expenses' => $monthlyExpenses,
                'incomes' => $monthlyIncomes,
            ],
            'chartTwo' => [
                'labels' => $monthlyLabels,
                'sales' => $monthlySales,
            ],
            'chartThree' => [
                'labels' => $catLabels,
                'values' => $catValues,
                'percentages' => $catPercentages,
            ],

            // Action Buttons
            'inventoryProductsUrl' => url('/admin/inventory-products'),
            'createGrnUrl' => url('/admin/grns/create'),
            'createProductUrl' => url('/admin/product-resource/products/create'),

            // Section Records
            'latestProducts' => $latestProducts,
            'latestOrders' => $latestOrders,
            'allProductsUrl' => url('/admin/product-resource/products'),
            'allOrdersUrl' => url('/admin/order-resource/orders'),

            // Sales Analyzer
            'salesAnalyzer' => $salesAnalyzer,
            'onlineSales' => $baseline['onlineSales'] ?? 0.0,
            'codSales' => $baseline['codSales'] ?? 0.0,
            'pendingCodSales' => $baseline['pendingCodSales'] ?? 0.0,
            'pendingCodCount' => $baseline['pendingCodCount'] ?? 0,
            'processingOrdersCount' => $baseline['processingOrdersCount'] ?? 0,
            'todayOrdersCount' => $baseline['todayOrdersCount'] ?? 0,
            'latestProcessingOrder' => $baseline['latestProcessingOrder'] ?? null,
            'pendingRefundsCount' => $baseline['pendingRefundsCount'] ?? 0,
            'pendingInquiriesCount' => $baseline['pendingInquiriesCount'] ?? 0,
            'delayedDispatchCount' => $baseline['delayedDispatchCount'] ?? 0,
            'customerRefundsUrl' => \App\Filament\Resources\CustomerReturnResource\CustomerReturnResource::getUrl('index'),
            'codSettlementsUrl' => \App\Filament\Resources\CodSettlementResource\CodSettlementResource::getUrl('index'),
            'contactInquiriesUrl' => \App\Filament\Resources\ContactInquiryResource\ContactInquiryResource::getUrl('index'),

            // Top Low Stock Inventory Section
            'topLowStockProducts' => $topLowStockProducts,
            'stockCountUrl' => url('/admin/stock-count'),
            'stockStats' => [
                'outOfStock' => $outOfStockCount,
                'lowStock' => $lowStockCount,
                'inStock' => $inStockCount,
                'total' => $allProducts->count(),
            ],

            // Profit & Loss Analysis
            'profitLossAnalysis' => $profitLossAnalysis,
            'plCategories' => $plCategories,
            'plSubCategories' => $plSubCategories,
            'plProducts' => $plProducts,
            'profitLossScope' => $this->profitLossScope,
            'profitLossPeriod' => $this->profitLossPeriod,
            'profitLossStartDate' => $this->profitLossStartDate,
            'profitLossEndDate' => $this->profitLossEndDate,
            'profitLossPdfUrl' => $profitLossPdfUrl,
            'profitLossPrintUrl' => $profitLossPrintUrl,
        ];
    }
}
