<?php

namespace App\Filament\Pages;


use App\Filament\Concerns\HasModulePermissions;
use App\Models\CreditApplication;
use App\Models\Item;
use App\Models\ItemColor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Part;
use App\Models\PartVariant;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    use HasModulePermissions;

    protected static string $permissionModule = 'reports';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'Laporan';
    protected static ?string $title = 'Laporan & Analitik Jomoto Center';
    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';
    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.reports';

    public string $activeTab = 'penjualan';
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?string $month = null;
    public ?string $year = null;
    public ?string $category = null;
    public ?string $status = null;
    public string $search = '';
    public string $sortBy = 'qty_desc';

    public function mount(): void
    {
        $this->year = now()->format('Y');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function getReportTabs(): array
    {
        return [
            'penjualan' => '1. Laporan Penjualan',
            'terlaris' => '2. Barang Terlaris',
            'motor' => '3. Penjualan Motor',
            'sparepart' => '4. Penjualan Sparepart',
            'pembayaran' => '5. Laporan Pembayaran',
            'kredit' => '6. Penjualan Kredit / Leasing',
            'stok' => '7. Produk & Stok',
            'customer' => '8. Laporan Customer',
        ];
    }

    protected function applyDateFilter($query, string $column = 'created_at')
    {
        if ($this->startDate) {
            $query->whereDate($column, '>=', $this->startDate);
        }
        if ($this->endDate) {
            $query->whereDate($column, '<=', $this->endDate);
        }
        if ($this->month) {
            $query->whereMonth($column, (int) $this->month);
        }
        if ($this->year) {
            $query->whereYear($column, (int) $this->year);
        }

        return $query;
    }

    public function getReportData(): array
    {
        return match ($this->activeTab) {
            'penjualan' => $this->getSalesReport(),
            'terlaris' => $this->getBestSellingReport(),
            'motor' => $this->getMotorSalesReport(),
            'sparepart' => $this->getSparepartSalesReport(),
            'pembayaran' => $this->getPaymentReport(),
            'kredit' => $this->getCreditReport(),
            'stok' => $this->getStockReport(),
            'customer' => $this->getCustomerReport(),
            default => $this->getSalesReport(),
        };
    }

    private function getSalesReport(): array
    {
        $query = Order::query()->with(['user', 'items']);
        $this->applyDateFilter($query);

        if ($this->status) {
            $query->where('status', $this->status);
        }
        if ($this->search !== '') {
            $s = '%' . $this->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('order_no', 'like', $s)
                    ->orWhere('buyer_name', 'like', $s)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $s));
            });
        }

        $orders = $query->latest()->get();
        $successOrders = $orders->whereIn('status', ['paid', 'processing', 'shipped', 'completed']);
        $cancelledOrders = $orders->where('status', 'cancelled');

        $motorSold = 0;
        $partSold = 0;
        foreach ($successOrders as $o) {
            foreach ($o->items as $it) {
                if ($it->itemable_type === ItemColor::class) {
                    $motorSold += (int) $it->quantity;
                } elseif (in_array($it->itemable_type, [PartVariant::class, Part::class], true) || $it->part_id || $it->part_variant_id) {
                    $partSold += (int) $it->quantity;
                }
            }
        }

        return [
            'summary' => [
                'total_transaksi' => $orders->count(),
                'total_omzet' => $successOrders->sum('total'),
                'motor_terjual' => $motorSold,
                'sparepart_terjual' => $partSold,
                'transaksi_berhasil' => $successOrders->count(),
                'transaksi_dibatalkan' => $cancelledOrders->count(),
            ],
            'rows' => $orders,
        ];
    }

    private function getBestSellingReport(): array
    {
        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status', ['paid', 'processing', 'shipped', 'completed']);

        $this->applyDateFilter($query, 'orders.created_at');

        if ($this->search !== '') {
            $query->where('order_items.name', 'like', '%' . $this->search . '%');
        }

        $rows = $query->select(
            'order_items.name',
            'order_items.itemable_type',
            'order_items.itemable_id',
            DB::raw('SUM(order_items.quantity) as total_qty'),
            DB::raw('SUM(order_items.line_total) as total_value')
        )
            ->groupBy('order_items.name', 'order_items.itemable_type', 'order_items.itemable_id')
            ->orderByDesc($this->sortBy === 'value_desc' ? 'total_value' : 'total_qty')
            ->get();

        return ['rows' => $rows];
    }

    private function getMotorSalesReport(): array
    {
        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('item_colors', 'order_items.itemable_id', '=', 'item_colors.id')
            ->join('items', 'item_colors.item_id', '=', 'items.id')
            ->join('category_types', 'items.category_type_id', '=', 'category_types.id')
            ->where('order_items.itemable_type', ItemColor::class)
            ->where('category_types.slug', 'motor');

        $this->applyDateFilter($query, 'orders.created_at');

        if ($this->status) {
            $query->where('orders.status', $this->status);
        }
        if ($this->search !== '') {
            $query->where('order_items.name', 'like', '%' . $this->search . '%');
        }

        $rows = $query->select(
            'order_items.name',
            'orders.purchase_type',
            'orders.status',
            DB::raw('SUM(order_items.quantity) as total_qty'),
            DB::raw('SUM(order_items.line_total) as total_value')
        )
            ->groupBy('order_items.name', 'orders.purchase_type', 'orders.status')
            ->orderByDesc('total_qty')
            ->get();

        return ['rows' => $rows];
    }

    private function getSparepartSalesReport(): array
    {
        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(function ($query) {
                $query->whereIn('order_items.itemable_type', [PartVariant::class, Part::class])
                    ->orWhereNotNull('order_items.part_id')
                    ->orWhereNotNull('order_items.part_variant_id');
            });

        $this->applyDateFilter($query, 'orders.created_at');

        if ($this->search !== '') {
            $query->where('order_items.name', 'like', '%' . $this->search . '%');
        }

        $rows = $query->select(
            'order_items.name',
            DB::raw('SUM(order_items.quantity) as total_qty'),
            DB::raw('SUM(order_items.line_total) as total_value')
        )
            ->groupBy('order_items.name')
            ->orderByDesc('total_qty')
            ->get();

        return ['rows' => $rows];
    }

    private function getPaymentReport(): array
    {
        $query = Order::query()->with('user');
        $this->applyDateFilter($query);

        if ($this->status) {
            $query->where('payment_status', $this->status);
        }
        if ($this->search !== '') {
            $s = '%' . $this->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('order_no', 'like', $s)
                    ->orWhere('buyer_name', 'like', $s);
            });
        }

        return ['rows' => $query->latest()->get()];
    }

    private function getCreditReport(): array
    {
        $query = CreditApplication::query()->with(['order.user']);
        $this->applyDateFilter($query);

        if ($this->status) {
            $query->where('status', $this->status);
        }
        if ($this->search !== '') {
            $s = '%' . $this->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('application_no', 'like', $s)
                    ->orWhere('leasing_name', 'like', $s)
                    ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', $s)->orWhere('buyer_name', 'like', $s));
            });
        }

        return ['rows' => $query->latest()->get()];
    }

    private function getStockReport(): array
    {
        $query = Item::query()->with('category');
        if ($this->search !== '') {
            $query->where('name', 'like', '%' . $this->search . '%');
        }
        if ($this->status) {
            $query->where('stock_status', $this->status);
        }

        return ['rows' => $query->orderBy('stock')->get()];
    }

    private function getCustomerReport(): array
    {
        $query = User::query()
            ->withCount('orders')
            ->withSum('orders', 'total')
            ->withMax('orders', 'created_at');

        if ($this->search !== '') {
            $s = '%' . $this->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', $s)->orWhere('email', 'like', $s);
            });
        }

        return ['rows' => $query->orderByDesc('orders_sum_total')->get()];
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->hasPermission('reports.view_any'), 403);

        $filename = 'laporan-' . $this->activeTab . '-' . now()->format('Ymd_His') . '.csv';
        $data = $this->getReportData();
        $rows = $data['rows'] ?? collect();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            foreach ($rows as $index => $row) {
                $arr = is_array($row) ? $row : $row->toArray();
                if ($index === 0) {
                    fputcsv($out, array_keys($arr));
                }
                fputcsv($out, array_map(fn ($v) => is_array($v) ? json_encode($v) : $v, array_values($arr)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
