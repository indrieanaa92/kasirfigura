@extends('layouts.app')

@section('title', 'Dashboard Admin - Inul Wijaya Pigura')

@section('content')
<div x-data="{ sidebarOpen: false }" class="min-h-screen flex flex-col lg:flex-row bg-stone-50">
    @include('layouts.partials.admin-sidebar')

    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Walnut & Gold Gradient Header Banner + Month Filter & Excel Export --}}
        <section class="rounded-3xl bg-gradient-to-r from-stone-900 via-stone-800 to-amber-900 p-6 sm:p-8 text-white shadow-xl shadow-stone-900/15 border border-amber-500/20">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-6">
                <div>
                    <span class="inline-flex items-center rounded-full bg-amber-500/20 border border-amber-400/30 px-3 py-1 text-xs font-semibold text-amber-200 backdrop-blur-sm">
                        Periode Laporan: {{ $monthLabel }}
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight">Dashboard Keuangan &amp; Penjualan</h1>
                    <p class="mt-1 text-sm text-stone-300">
                        Pantau pemasukan harian, mingguan, produk terlaris, dan arsip pembukuan per bulan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                        <input type="month"
                               name="month"
                               value="{{ $selectedMonth }}"
                               onchange="this.form.submit()"
                               style="color-scheme: dark;"
                               class="min-h-[44px] flex-1 sm:flex-initial rounded-xl border border-amber-400/30 bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white backdrop-blur-sm focus:outline-none focus:ring-2 focus:ring-amber-400/60 cursor-pointer">

                        @if ($selectedMonth !== $currentMonth)
                            <a href="{{ route('admin.dashboard') }}"
                               class="min-h-[44px] inline-flex items-center rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-3.5 py-2.5 text-xs font-semibold text-white transition">
                                Reset ke Bulan Ini
                            </a>
                        @endif
                    </form>

                    <a href="{{ route('admin.reports.export', ['month' => $selectedMonth]) }}"
                       class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-stone-950 px-4 py-2.5 text-sm font-bold shadow-md transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Export Excel (.xlsx)
                    </a>
                </div>
            </div>
        </section>

        {{-- Revenue Widgets --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-amber-700 via-amber-600 to-orange-600 p-5 text-white shadow-lg shadow-amber-700/20">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-100">Pemasukan Hari Ini</p>
                <p class="mt-2 text-2xl font-extrabold">Rp {{ number_format($dailyRevenue, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-amber-100/90">{{ $todayLabel }} &bull; {{ $dailyTransactionCount }} transaksi</p>
            </div>

            <div class="rounded-2xl bg-white p-5 border border-stone-200/80 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Pemasukan Minggu Ini</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-700">Rp {{ number_format($weeklyRevenue, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-stone-500">{{ $currentWeekLabel }} &bull; {{ $weeklyTransactionCount }} transaksi</p>
            </div>

            <div class="rounded-2xl bg-white p-5 border border-stone-200/80 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Penghasilan ({{ $monthLabel }})</p>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">Rp {{ number_format($filteredRevenue, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-stone-500">
                    Uang Masuk: <strong class="text-emerald-700">Rp {{ number_format($filteredPaidRevenue ?? $filteredRevenue, 0, ',', '.') }}</strong>
                </p>
            </div>

            <div class="rounded-2xl bg-white p-5 border border-stone-200/80 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Volume ({{ $monthLabel }})</p>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $filteredTransactionCount }} Transaksi</p>
                <p class="mt-1 text-xs text-stone-500">
                    {{ $filteredUnitsSold }} unit figura terjual
                    @if (($filteredRemainingDebt ?? 0) > 0)
                        &bull; <a href="{{ route('admin.receivables.index') }}" class="font-bold text-rose-600 underline hover:text-rose-800">Kurang Bayar: Rp {{ number_format($filteredRemainingDebt, 0, ',', '.') }} ({{ $filteredUnpaidCount }} trx)</a>
                    @endif
                </p>
            </div>
        </section>

        {{-- Daily & Weekly Revenue Breakdown --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Daily Breakdown --}}
            <div class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Pemasukan Setiap Hari</h2>
                        <p class="text-xs text-stone-500">Rincian pemasukan harian pada {{ $monthLabel }}</p>
                    </div>
                    <span class="inline-flex rounded-full bg-amber-50 border border-amber-200/70 px-2.5 py-1 text-xs font-semibold text-amber-800">
                        {{ $dailyBreakdown->count() }} Hari Aktif
                    </span>
                </div>

                <div class="max-h-72 overflow-y-auto divide-y divide-stone-100">
                    @forelse ($dailyBreakdown as $day)
                        <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-amber-50/30 transition">
                            <div>
                                <p class="text-sm font-semibold text-stone-800">{{ $day['label'] }}</p>
                                <p class="text-xs text-stone-500">{{ $day['transaction_count'] }} transaksi</p>
                            </div>
                            <p class="text-sm font-bold text-amber-700 whitespace-nowrap">
                                Rp {{ number_format($day['total_revenue'], 0, ',', '.') }}
                            </p>
                        </div>
                    @empty
                        <p class="px-6 py-8 text-sm text-stone-500 text-center">
                            Belum ada pemasukan harian pada bulan {{ $monthLabel }}.
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Weekly Breakdown --}}
            <div class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Pemasukan Tiap Minggu</h2>
                        <p class="text-xs text-stone-500">Rekap per minggu pada {{ $monthLabel }}</p>
                    </div>
                    <span class="inline-flex rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-700">
                        {{ $weeklyBreakdown->count() }} Minggu
                    </span>
                </div>

                @php
                    $maxWeeklyRevenue = max(1, (float) ($weeklyBreakdown->max('total_revenue') ?? 0));
                @endphp
                <div class="p-6 space-y-4">
                    @foreach ($weeklyBreakdown as $week)
                        @php
                            $weekPercent = $week['total_revenue'] > 0
                                ? min(100, round(($week['total_revenue'] / $maxWeeklyRevenue) * 100))
                                : 0;
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <span class="font-bold text-stone-900">{{ $week['label'] }}</span>
                                    <span class="text-xs text-stone-500 ml-1">({{ $week['range_label'] }})</span>
                                </div>
                                <div class="text-right whitespace-nowrap">
                                    <span class="font-bold text-amber-700">Rp {{ number_format($week['total_revenue'], 0, ',', '.') }}</span>
                                    <span class="text-xs text-stone-500 ml-1">&bull; {{ $week['transaction_count'] }} trx</span>
                                </div>
                            </div>
                            <div class="h-2 w-full rounded-full bg-stone-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-amber-600 to-orange-500"
                                     style="width: {{ $weekPercent }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Top Selling Frames & Monthly Transactions --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- Top Selling Products Card --}}
            <div class="xl:col-span-5 rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Figura Paling Banyak Terjual</h2>
                        <p class="text-xs text-stone-500">Periode {{ $monthLabel }}</p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    @forelse ($topProducts as $index => $item)
                        @php
                            $maxQty = max(1, (int) ($topProducts->first()->total_qty ?? 1));
                            $percentage = min(100, round(((int) $item->total_qty / $maxQty) * 100));
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <div class="min-w-0">
                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-800 mr-1.5">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="font-semibold text-stone-800">{{ $item->product_name }}</span>
                                    <span class="text-xs text-stone-500">({{ $item->product_size }})</span>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-bold text-amber-700">{{ $item->total_qty }} pcs</span>
                                </div>
                            </div>
                            <div class="h-2 w-full rounded-full bg-stone-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-amber-600 to-orange-500"
                                     style="width: {{ $percentage }}%"></div>
                            </div>
                            <p class="text-xs text-stone-500 text-right">
                                Kontribusi: Rp {{ number_format($item->total_sales, 0, ',', '.') }}
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-stone-500 text-center py-8">Belum ada penjualan figura pada bulan {{ $monthLabel }}.</p>
                    @endforelse
                </div>
            </div>

            {{-- Monthly Transactions Table --}}
            <div class="xl:col-span-7 rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between gap-3 bg-white">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Riwayat Transaksi</h2>
                        <p class="text-xs text-stone-500">Menampilkan seluruh transaksi bulan {{ $monthLabel }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200/70 px-3 py-1 text-xs font-semibold text-amber-800">
                        {{ $transactions->count() }} Transaksi
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-amber-50/70 text-xs uppercase text-amber-900 font-semibold">
                            <tr>
                                <th class="px-5 py-3">Invoice</th>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-5 py-3">Kasir</th>
                                <th class="px-5 py-3">Pembeli</th>
                                <th class="px-5 py-3">Metode</th>
                                <th class="px-5 py-3">Item</th>
                                <th class="px-5 py-3 text-right">Total</th>
                                <th class="px-5 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($transactions as $trx)
                                <tr class="hover:bg-amber-50/30 transition">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-stone-800">
                                        {{ $trx->invoice_number }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-stone-500 whitespace-nowrap">
                                        {{ $trx->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-medium text-stone-700">
                                        {{ $trx->user?->name ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <div class="font-semibold text-stone-800">{{ $trx->customer_name ?? 'Umum' }}</div>
                                        <span class="mt-0.5 inline-flex rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-stone-700">
                                            {{ $trx->customer_type_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                                        <span class="inline-flex rounded-lg bg-amber-50 border border-amber-200/70 px-2 py-0.5 font-semibold text-amber-800">
                                            {{ $trx->payment_method_label }}
                                        </span>
                                        <div class="mt-1">
                                            @if ($trx->remaining_amount > 0)
                                                <span class="inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $trx->payment_status === 'hutang' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800' }}">
                                                    {{ $trx->payment_status_label }}
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800">
                                                    Lunas
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-stone-600">
                                        @foreach ($trx->details as $detail)
                                            <div>{{ $detail->product?->name ?? 'Produk Dihapus' }} ({{ $detail->product?->size }}) &times; {{ $detail->quantity }}</div>
                                        @endforeach
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="font-bold text-amber-700">
                                            Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                        </div>
                                        @if ($trx->remaining_amount > 0)
                                            <div class="text-[11px] text-stone-500">
                                                DP: Rp {{ number_format($trx->paid_amount, 0, ',', '.') }}
                                            </div>
                                            <div class="text-[11px] font-bold text-rose-600">
                                                Kurang: Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap space-x-1">
                                        @if ($trx->remaining_amount > 0)
                                            <form method="POST"
                                                  action="{{ route('admin.transactions.pay', $trx) }}"
                                                  onsubmit="return confirm('Tandai transaksi {{ $trx->invoice_number }} sebagai LUNAS (sisa Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }})?');"
                                                  class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="Lunasi Pembayaran"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-2.5 py-1 text-xs font-bold transition cursor-pointer">
                                                    Lunasi
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST"
                                              action="{{ route('admin.transactions.destroy', $trx) }}"
                                              onsubmit="return confirm('Hapus riwayat transaksi {{ $trx->invoice_number }}? Stok figura akan otomatis dikembalikan.');"
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Hapus Transaksi"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 active:bg-red-200 text-red-700 px-2.5 py-1 text-xs font-semibold transition cursor-pointer">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-10 text-center text-sm text-stone-500">
                                        Belum ada data transaksi pada bulan {{ $monthLabel }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
@endsection
