@extends('layouts.app')

@section('title', 'Piutang (DP & Hutang) - Inul Wijaya Pigura')

@section('content')
<div x-data="{ sidebarOpen: false }" class="min-h-screen flex flex-col lg:flex-row bg-stone-50">
    @include('layouts.partials.admin-sidebar')

    <main x-data="receivablesManager()" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-stone-900">Piutang &amp; Pembayaran Belum Lunas</h1>
                <p class="text-sm text-stone-500">Pantau dan lunasi seluruh transaksi DP atau Hutang lintas tanggal &amp; bulan. Laporan keuangan &amp; Excel otomatis menyesuaikan saat dilunasi.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}"
               class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 rounded-xl bg-stone-900 hover:bg-stone-800 px-4 py-2.5 text-xs font-bold text-white shadow transition">
                Lihat Laporan &amp; Export Excel
            </a>
        </div>

        {{-- Summary Stat Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-gradient-to-br from-rose-700 via-rose-600 to-orange-600 p-5 text-white shadow-lg shadow-rose-700/20">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-100">Total Kurang Bayar (Piutang)</p>
                <p class="mt-2 text-2xl font-extrabold font-mono">Rp {{ number_format($totalRemainingDebt, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-rose-100/90">{{ $totalUnpaidCount }} transaksi belum lunas</p>
            </div>

            <div class="rounded-2xl bg-white border border-stone-200/80 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total DP Masuk (Dari Belum Lunas)</p>
                <p class="mt-2 text-2xl font-extrabold font-mono text-blue-700">Rp {{ number_format($totalDpCollected, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-stone-500">{{ $dpCount }} transaksi DP &bull; {{ $hutangCount }} transaksi Hutang</p>
            </div>

            <div class="rounded-2xl bg-white border border-stone-200/80 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Sinkronisasi Laporan</p>
                <p class="mt-2 text-base font-extrabold text-emerald-700">Otomatis Ter-update</p>
                <p class="mt-1 text-xs text-stone-500">Saat dilunasi, status &amp; tanggal lunas langsung masuk ke Dashboard &amp; Excel.</p>
            </div>
        </div>

        {{-- Filter Tabs & Search --}}
        <div class="rounded-2xl bg-white border border-stone-200/80 p-4 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-xl bg-stone-100">
                <a href="{{ route('admin.receivables.index', ['filter' => 'unpaid', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $filter === 'unpaid' ? 'bg-rose-600 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900' }}">
                    Semua Belum Lunas ({{ $totalUnpaidCount }})
                </a>
                <a href="{{ route('admin.receivables.index', ['filter' => 'dp', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $filter === 'dp' ? 'bg-blue-600 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900' }}">
                    DP ({{ $dpCount }})
                </a>
                <a href="{{ route('admin.receivables.index', ['filter' => 'hutang', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $filter === 'hutang' ? 'bg-rose-700 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900' }}">
                    Hutang ({{ $hutangCount }})
                </a>
                <a href="{{ route('admin.receivables.index', ['filter' => 'settled', 'search' => $search]) }}"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $filter === 'settled' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900' }}">
                    Riwayat Sudah Lunas
                </a>
            </div>

            <form method="GET" action="{{ route('admin.receivables.index') }}" class="flex gap-2 w-full lg:w-80">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari pembeli atau no. invoice..."
                       class="flex-1 min-h-[42px] rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm focus:border-amber-600 focus:bg-white focus:outline-none">
                <button type="submit"
                        class="min-h-[42px] rounded-xl bg-stone-900 hover:bg-stone-800 px-4 py-2 text-xs font-bold text-white cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        {{-- Table --}}
        <div class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-amber-50/70 text-xs uppercase text-amber-900 font-semibold">
                        <tr>
                            <th class="px-5 py-3.5">Invoice &amp; Tanggal</th>
                            <th class="px-5 py-3.5">Pembeli</th>
                            <th class="px-5 py-3.5">Item Figura</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Total Tagihan</th>
                            <th class="px-5 py-3.5 text-right">DP / Dibayar</th>
                            <th class="px-5 py-3.5 text-right">Kurang Bayar</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($transactions as $trx)
                            <tr class="hover:bg-amber-50/30 transition">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-stone-900">{{ $trx->invoice_number }}</div>
                                    <div class="text-[11px] text-stone-500">{{ $trx->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}</div>
                                    @if ($trx->paid_at && $trx->remaining_amount <= 0)
                                        <div class="text-[10px] font-semibold text-emerald-700 mt-0.5">
                                            Lunas: {{ $trx->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <div class="font-bold text-stone-900">{{ $trx->customer_name ?? 'Umum' }}</div>
                                    <div class="text-[11px] text-stone-500">Kasir: {{ $trx->user?->name ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-stone-600">
                                    @foreach ($trx->details as $detail)
                                        <div>{{ $detail->product?->name ?? 'Produk Dihapus' }} ({{ $detail->product?->size }}) &times; {{ $detail->quantity }}</div>
                                    @endforeach
                                </td>
                                <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                                    @if ($trx->remaining_amount > 0)
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $trx->payment_status === 'hutang' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $trx->payment_status_label }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-emerald-800">
                                            Lunas
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-bold text-stone-800 whitespace-nowrap">
                                    Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-blue-700 whitespace-nowrap">
                                    Rp {{ number_format($trx->paid_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-extrabold whitespace-nowrap {{ $trx->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                    Rp {{ number_format($trx->remaining_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if ($trx->remaining_amount > 0)
                                        <button type="button"
                                                @click="openPayModal({{ $trx->id }}, '{{ addslashes($trx->invoice_number) }}', '{{ addslashes($trx->customer_name ?? 'Umum') }}', {{ (float) $trx->total_amount }}, {{ (float) $trx->paid_amount }}, {{ (float) $trx->remaining_amount }})"
                                                class="inline-flex items-center gap-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition cursor-pointer">
                                            Bayar / Lunasi
                                        </button>
                                    @else
                                        <span class="text-xs font-semibold text-emerald-700">✓ Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-stone-500">
                                    @if ($filter === 'settled')
                                        Belum ada riwayat transaksi DP/Hutang yang telah dilunasi.
                                    @else
                                        Tidak ada transaksi DP atau Hutang yang belum lunas. Semua pembayaran sudah lunas! 🎉
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Bayar Cicilan / Lunasi (Admin) --}}
        <div x-show="payModal.open"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div @click.outside="payModal.open = false"
                 class="w-full max-w-md rounded-3xl bg-white shadow-2xl border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-stone-900 to-emerald-900 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold">Bayar Cicilan / Pelunasan</h3>
                        <p class="text-xs text-emerald-200/90" x-text="payModal.invoice + ' • ' + payModal.customer"></p>
                    </div>
                    <button type="button" @click="payModal.open = false" class="text-xl leading-none text-stone-300 hover:text-white cursor-pointer">&times;</button>
                </div>

                <form :action="`/admin/transactions/${payModal.id}/pay`" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="rounded-2xl bg-stone-50 border border-stone-200 p-4 text-xs space-y-1.5">
                        <div class="flex justify-between text-stone-600">
                            <span>Total Tagihan:</span>
                            <span class="font-bold font-mono text-stone-900" x-text="formatRupiah(payModal.total)"></span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>Sudah Dibayar (DP):</span>
                            <span class="font-bold font-mono text-blue-700" x-text="formatRupiah(payModal.paid)"></span>
                        </div>
                        <div class="pt-1.5 border-t border-stone-200 flex justify-between text-sm">
                            <span class="font-bold text-rose-700">Kurang Bayar:</span>
                            <span class="font-extrabold font-mono text-rose-700" x-text="formatRupiah(payModal.remaining)"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Nominal Pembayaran (Rp)</label>
                        <input type="number"
                               name="amount"
                               min="1"
                               step="1000"
                               required
                               x-model.number="payModal.amount"
                               class="w-full min-h-[44px] rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2 text-base font-bold font-mono text-stone-900 focus:border-emerald-600 focus:bg-white focus:outline-none">
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button type="button"
                                    @click="payModal.amount = payModal.remaining"
                                    class="rounded-lg bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 cursor-pointer">
                                Lunasi Semua (<span x-text="formatRupiah(payModal.remaining)"></span>)
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button"
                                @click="payModal.open = false"
                                class="min-h-[42px] rounded-xl bg-stone-100 hover:bg-stone-200 px-4 py-2 text-xs font-bold text-stone-700 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="min-h-[42px] rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2 text-xs font-bold text-white shadow cursor-pointer">
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    function receivablesManager() {
        return {
            payModal: {
                open: false,
                id: null,
                invoice: '',
                customer: '',
                total: 0,
                paid: 0,
                remaining: 0,
                amount: 0,
            },
            openPayModal(id, invoice, customer, total, paid, remaining) {
                this.payModal = {
                    open: true,
                    id,
                    invoice,
                    customer,
                    total,
                    paid,
                    remaining,
                    amount: remaining,
                };
            },
            formatRupiah(val) {
                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
            }
        };
    }
</script>
@endsection
