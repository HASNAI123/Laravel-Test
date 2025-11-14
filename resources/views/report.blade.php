<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Order Summary Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 30px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .filter-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-success:hover {
            background-color: #218838;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card:nth-child(2) {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .card:nth-child(3) {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .card:nth-child(4) {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .card-title {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .card-value {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .card-subtitle {
            font-size: 12px;
            opacity: 0.8;
        }
        .top-products {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .top-products h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
        }
        .top-products ul {
            list-style: none;
        }
        .top-products li {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
        }
        .top-products li:last-child {
            border-bottom: none;
        }
        .top-products .rank {
            font-weight: bold;
            color: #667eea;
            margin-right: 10px;
        }
        .table-container {
            overflow-x: auto;
            margin-top: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        thead {
            background-color: #343a40;
            color: white;
        }
        th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 14px;
        }
        tbody tr:hover {
            background-color: #f8f9fa;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .export-section {
            margin-bottom: 20px;
            display: flex;
            justify-content: flex-end;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Product Order Summary Report</h1>

        <form method="GET" action="{{ route('report.index') }}" class="filter-section">
            <div class="filter-group">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" required>
            </div>
            <div class="filter-group">
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" required>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>

        <div class="export-section">
            <a href="{{ route('report.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-success">
                📥 Download Excel
            </a>
        </div>

        <div class="summary-cards">
            <div class="card">
                <div class="card-title">Total Orders</div>
                <div class="card-value">{{ number_format($totalOrders) }}</div>
                <div class="card-subtitle">Orders in selected period</div>
            </div>
            <div class="card">
                <div class="card-title">Total Revenue</div>
                <div class="card-value">${{ number_format($totalRevenue, 2) }}</div>
                <div class="card-subtitle">Total sales amount</div>
            </div>
            <div class="card">
                <div class="card-title">Average Order Value</div>
                <div class="card-value">${{ number_format($averageOrderValue, 2) }}</div>
                <div class="card-subtitle">Per order average</div>
            </div>
            <div class="card">
                <div class="card-title">Date Range</div>
                <div class="card-value" style="font-size: 18px;">{{ $startDate }}</div>
                <div class="card-subtitle">to {{ $endDate }}</div>
            </div>
        </div>

        @if($topProducts->count() > 0)
        <div class="top-products">
            <h3>Top 3 Best-Selling Products</h3>
            <ul>
                @foreach($topProducts as $index => $product)
                <li>
                    <span>
                        <span class="rank">#{{ $index + 1 }}</span>
                        {{ $product->name }}
                    </span>
                    <span><strong>{{ number_format($product->total_quantity) }}</strong> units sold</span>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="table-container">
            <h3 style="margin-bottom: 15px; color: #333;">Detailed Order Items</h3>
            <table>
                <thead>
                    <tr>
                        <th>Order Date</th>
                        <th>Customer</th>
                        <th>State</th>
                        <th>Category</th>
                        <th>Product</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-right">Unit Price</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detailedData as $item)
                    <tr>
                        <td>{{ $item->order_date->format('Y-m-d') }}</td>
                        <td>{{ $item->customer_name }}</td>
                        <td>{{ $item->state }}</td>
                        <td>{{ $item->category_name }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-right">${{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-right"><strong>${{ number_format($item->subtotal, 2) }}</strong></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 40px; color: #999;">
                            No orders found for the selected date range.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

