<x-layout title="Dasbor Operasional">
    <h2 class="text-xl font-bold mb-4">Dasbor Operasional</h2>

    <div class="grid grid-2 mb-4">
        @if($showBooking)
        <div class="card">
            <h3 class="font-semibold mb-2">Booking Hari Ini</h3>
            <div class="text-2xl font-bold">{{ $bookingsToday ?? 0 }}</div>
            <p class="text-sm text-gray-600">Jadwal booking untuk hari ini</p>
        </div>
        @endif

        @if($showWO)
        <div class="card">
            <h3 class="font-semibold mb-2">WO Sedang Dikerjakan</h3>
            <div class="text-2xl font-bold">{{ $woInProgress ?? 0 }}</div>
            <p class="text-sm text-gray-600">In Progress, Waiting for Parts, Quality Control</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">WO Selesai Belum Tagih</h3>
            <div class="text-2xl font-bold">{{ $woCompleted ?? 0 }}</div>
            <p class="text-sm text-gray-600">Status Completed, siap invoice</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">WO Sudah Tagih</h3>
            <div class="text-2xl font-bold">{{ $woInvoiced ?? 0 }}</div>
            <p class="text-sm text-gray-600">Status Invoiced, menunggu pembayaran</p>
        </div>

        @if($role === 'MEK' && isset($myWO))
        <div class="card">
            <h3 class="font-semibold mb-2">WO Saya</h3>
            <ul class="space-y-1">
                @foreach($myWO as $wo)
                <li>{{ $wo->wo_no }} - {{ $wo->status }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @endif

        @if($showStock)
        <div class="card">
            <h3 class="font-semibold mb-2">Stok Menipis</h3>
            @if(isset($stockShortage) && $stockShortage->count() > 0)
            <ul class="space-y-1">
                @foreach($stockShortage as $item)
                <li>{{ $item->sku ?? '-' }}: kekurangan {{ $item->shortage_qty ?? '-' }}</li>
                @endforeach
            </ul>
            @else
            <p class="text-sm text-gray-600">Tidak ada kekurangan stok</p>
            @endif
        </div>
        @endif

        @if($showInvoice)
        <div class="card">
            <h3 class="font-semibold mb-2">Invoice Belum Lunas</h3>
            <div class="text-2xl font-bold">{{ $unpaidInvoices->count() ?? 0 }}</div>
            <p class="text-sm text-gray-600">Status issued atau partially_paid</p>
        </div>
        @endif
    </div>

    <div class="card mt-4">
        <h3 class="font-semibold mb-2">Keterangan Widget</h3>
        <p class="text-sm text-gray-600">
            Widget ditampilkan sesuai peran Anda ({{ $role }}).
            <strong>OWN:</strong> semua widget.
            <strong>ADM:</strong> jadwal dan WO.
            <strong>MEK:</strong> WO milik Anda.
            <strong>GDG:</strong> stok dan kekurangan.
            <strong>KSR:</strong> invoice belum bayar.
        </p>
    </div>
</x-layout>
