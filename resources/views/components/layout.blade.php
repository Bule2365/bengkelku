<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Sistem Manajemen Bengkel' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; }
        .app { display: flex; flex-direction: column; min-height: 100vh; }
        header { background: #1f2937; color: #fff; padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; }
        header h1 { font-size: 1.125rem; margin: 0; }
        nav a { color: #9ca3af; text-decoration: none; margin-left: 1.5rem; font-size: 0.875rem; }
        nav a:hover { color: #fff; }
        main { flex: 1; padding: 1.5rem; width: 100%; }
        .container { max-width: 100%; }
        .flash { padding: 0.75rem; border-radius: 0.375rem; margin-bottom: 1rem; }
        .flash.success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .flash.error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.5rem 0.75rem; text-align: left; border-bottom: 1px solid #e5e7bb; }
        th { background: #f9fafb; font-weight: 600; font-size: 0.875rem; }
        .btn { padding: 0.5rem 1rem; border: 1px solid #d1d5db; background: #fff; border-radius: 0.375rem; cursor: pointer; font-size: 0.875rem; }
        .btn:hover { background: #f9fafb; }
        .btn.primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        .btn.primary:hover { background: #1d4ed8; }
        .btn.danger { background: #dc2626; color: #fff; border-color: #dc2626; }
        .btn.small { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        input, select, textarea { padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem; font-size: 0.875rem; width: 100%; }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.25rem; }
        .form-group { margin-bottom: 1rem; }
        .grid { display: grid; gap: 1rem; }
        .grid-2 { grid-template-columns: 1fr 1fr; }
        .badge { display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge.bg-blue-100 { background: #dbeafe; color: #1e40af; }
        .badge.bg-green-100 { background: #dcfce7; color: #166534; }
        .badge.bg-yellow-100 { background: #fef3c7; color: #92400e; }
        .badge.bg-red-100 { background: #fee2e2; color: #991b1b; }
        .badge.bg-gray-100 { background: #f3f4f6; color: #374151; }
        .space-y-2 > * + * { margin-top: 0.5rem; }
        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 0.5rem; }
        .gap-4 { gap: 1rem; }
        .w-full { width: 100%; }
        .mt-4 { margin-top: 1rem; }
        .mb-4 { margin-bottom: 1rem; }
        .text-sm { font-size: 0.875rem; }
        .text-gray-600 { color: #4b5563; }
        .text-center { text-align: center; }
        .hidden { display: none; }
        .card { background: #fff; border-radius: 0.5rem; border: 1px solid #e5e7bb; padding: 1.5rem; }
        @media (max-width: 640px) {
            .grid-2 { grid-template-columns: 1fr; }
            header { flex-direction: column; gap: 0.75rem; align-items: stretch; }
            nav { display: flex; gap: 1rem; border-top: 1px solid #374151; padding-top: 0.75rem; margin-top: 0.75rem; }
            nav a { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="app">
        <header>
            <h1>Sistem Manajemen Bengkel</h1>
            <nav>
                @auth
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('settings.index') }}">Pengaturan</a>
                    <a href="{{ route('settings.calendar') }}">Kalender</a>
                    @can('service_catalog.view')
                        <a href="{{ route('services.index') }}">Layanan</a>
                    @endcan
                    @can('customer.view')
                        <a href="{{ route('customers.index') }}">Pelanggan</a>
                    @endcan
                    @can('customer.create')
                        <a href="{{ route('customers.index') }}#impor" style="font-size:0.75rem; opacity:0.8;">Impor</a>
                    @endcan
                    @can('booking.view')
                        <a href="{{ route('bookings.index') }}">Booking</a>
                    @endcan
                    @can('intake.create')
                        <a href="{{ route('service.checkin.create') }}">Check-in</a>
                    @endcan
                    @can('work_order.view')
                        <a href="{{ route('service.work-orders.list') }}">Work Order</a>
                    @endcan
                    @can('work_order.update')
                        <a href="{{ route('service.complaints.index') }}">Komplain</a>
                    @endcan
                    @can('account.view')
                        <a href="{{ route('users.index') }}">Pengguna</a>
                    @endcan
                    @can('audit_log.view')
                        <a href="{{ route('audit-logs.index') }}">Audit Log</a>
                    @endcan
                    @can('stock_adjustment.view')
                        <a href="{{ route('approval-requests.index') }}">Persetujuan</a>
                    @endcan
                    @can('invoice.view')
                        <a href="{{ route('invoices.index') }}">Invoice</a>
                    @endcan
                    @can('dashboard')
                        <a href="{{ route('reports.dashboard') }}">Dasbor</a>
                    @endcan
                    @can('report_revenue')
                        <a href="{{ route('reports.revenue') }}">Laporan Pendapatan</a>
                    @endcan
                    @can('report_stock')
                        <a href="{{ route('reports.stock') }}">Laporan Stok</a>
                    @endcan
                    @can('sparepart.view')
                        <a href="{{ route('inventory.index') }}">Stok</a>
                    @endcan
                    @can('goods_receipt.view')
                        <a href="{{ route('inventory.goods-receipt.index') }}">Penerimaan</a>
                    @endcan
                    @can('stock_opname.view')
                        <a href="{{ route('inventory.opname.index') }}">Opname</a>
                    @endcan
                    @can('supplier.view')
                        <a href="{{ route('inventory.supplier.index') }}">Supplier</a>
                    @endcan
                    @can('part_issue.confirm')
                        <a href="{{ route('service.part-issue.confirm.index') }}">Konfirmasi Pemakaian</a>
                    @endcan
                    @can('stock_shortage.view')
                        <a href="{{ route('service.stock-shortage.index') }}">Kekurangan Stok</a>
                    @endcan
                    <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Keluar</a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                        @csrf
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                @endauth
            </nav>
        </header>

        <main>
            <div class="container">
                @if(session('success'))
                    <div class="flash success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="flash error">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
