<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SalesReportExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithCustomStartCell, WithTitle, WithEvents
{
    protected $startDate;
    protected $endDate;
    protected $summaryData;
    protected $detailedData;

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->loadData();
    }

    protected function loadData()
    {
        // Summary data
        $totalOrders = Order::whereBetween('order_date', [$this->startDate, $this->endDate])->count();
        $totalRevenue = Order::whereBetween('order_date', [$this->startDate, $this->endDate])->sum('total_amount');
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $topProducts = OrderItem::select('products.name', DB::raw('SUM(order_items.quantity) as total_quantity'))
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.order_date', [$this->startDate, $this->endDate])
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(3)
            ->get();

        // Detailed data
        $this->detailedData = OrderItem::select([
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
            ->whereBetween('orders.order_date', [$this->startDate, $this->endDate])
            ->orderBy('orders.order_date', 'desc')
            ->orderBy('orders.id')
            ->get()
            ->map(function ($item) {
                // Convert order_date string to Carbon instance
                $item->order_date = Carbon::parse($item->order_date);
                return $item;
            });

        $this->summaryData = [
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'average_order_value' => $averageOrderValue,
            'top_products' => $topProducts,
        ];
    }

    public function array(): array
    {
        $data = [];

        // Add detailed data rows
        foreach ($this->detailedData as $item) {
            $data[] = [
                $item->order_date->format('Y-m-d'),
                $item->customer_name,
                $item->state,
                $item->category_name,
                $item->product_name,
                $item->quantity,
                number_format($item->unit_price, 2),
                number_format($item->subtotal, 2),
            ];
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Order Date',
            'Customer',
            'State',
            'Category',
            'Product',
            'Quantity',
            'Unit Price',
            'Subtotal',
        ];
    }

    public function startCell(): string
    {
        return 'A7'; // Start after summary section
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 25,
            'C' => 15,
            'D' => 20,
            'E' => 25,
            'F' => 12,
            'G' => 15,
            'H' => 15,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Detailed table headers
        $headerRange = 'A7:H7';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4472C4');
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Apply borders to all data cells
        $lastRow = 7 + count($this->detailedData);
        $dataRange = 'A7:H' . $lastRow;
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ]);

        // Align numeric columns
        $sheet->getStyle('F8:H' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A8:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        return [];
    }

    public function title(): string
    {
        return 'Sales Report';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Title
                $sheet->setCellValue('A1', 'Product Order Summary Report');
                $sheet->mergeCells('A1:H1');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Date range
                $sheet->setCellValue('A2', 'Date Range: ' . $this->startDate . ' to ' . $this->endDate);
                $sheet->mergeCells('A2:H2');
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Summary section
                $sheet->setCellValue('A4', 'Summary');
                $sheet->mergeCells('A4:B4');
                $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A4')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE0E0E0');

                $sheet->setCellValue('A5', 'Total Orders:');
                $sheet->setCellValue('B5', $this->summaryData['total_orders']);
                $sheet->setCellValue('A6', 'Total Revenue:');
                $sheet->setCellValue('B6', '$' . number_format($this->summaryData['total_revenue'], 2));
                $sheet->setCellValue('D5', 'Average Order Value:');
                $sheet->setCellValue('E5', '$' . number_format($this->summaryData['average_order_value'], 2));
                $sheet->setCellValue('D6', 'Top 3 Products:');
                
                $row = 6;
                foreach ($this->summaryData['top_products'] as $index => $product) {
                    $sheet->setCellValue('E' . $row, ($index + 1) . '. ' . $product->name . ' (' . $product->total_quantity . ' units)');
                    $row++;
                }
            },
        ];
    }
}
