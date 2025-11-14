<?php

namespace App\Http\Controllers;

use App\Exports\SalesReportExport;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        // Summary queries (each separate as required)
        $totalOrders = Order::whereBetween('order_date', [$startDate, $endDate])->count();
        
        $totalRevenue = Order::whereBetween('order_date', [$startDate, $endDate])
            ->sum('total_amount');

        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Top 3 best-selling products
        $topProducts = OrderItem::select('products.name', DB::raw('SUM(order_items.quantity) as total_quantity'))
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(3)
            ->get();

        // Detailed table with optimized query (no N+1)
        $detailedData = OrderItem::select([
                'orders.order_date',
                'customers.name as customer_name',
                'customers.state',
                'categories.name as category_name',
                'products.name as product_name',
                'order_items.quantity',
                'order_items.unit_price',
                DB::raw('order_items.quantity * order_items.unit_price as subtotal')
            ])
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('customers', 'orders.customer_id', '=', 'customers.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->orderBy('orders.order_date', 'desc')
            ->orderBy('orders.id')
            ->get()
            ->map(function ($item) {
                // Convert order_date string to Carbon instance
                $item->order_date = Carbon::parse($item->order_date);
                return $item;
            });

        return view('report', compact(
            'totalOrders',
            'totalRevenue',
            'averageOrderValue',
            'topProducts',
            'detailedData',
            'startDate',
            'endDate'
        ));
    }

    public function export(Request $request)
    {
        $startDate = $request->input('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        return Excel::download(
            new SalesReportExport($startDate, $endDate),
            'sales-report-' . $startDate . '-to-' . $endDate . '.xlsx'
        );
    }
}
