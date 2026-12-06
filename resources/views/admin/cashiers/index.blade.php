@extends('layouts.app')

@section('title', 'Kelola Akun Kasir - Inul Wijaya Pigura')

@section('content')
<div x-data="{ sidebarOpen: false }" class="min-h-screen flex flex-col lg:flex-row bg-stone-50">
    @include('layouts.partials.admin-sidebar')

    <main x-data="cashierManager(@js($cashiers))" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-stone-900">Kelola Akun Kasir</h1>
                <p class="text-sm text-stone-500">Tambah, edit, atau atur kata sandi user yang dapat login sebagai Kasir POS.</p>
            </div>

            <button type="button"
                    @click="openCreate()"
                    class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-700 via-amber-600 to-orange-600 hover:from-amber-800 hover:via-amber-700 hover:to-orange-700 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-amber-700/20 transition cursor-pointer">
                <span>+ Tambah User Kasir</span>
            </button>
        </div>

        {{-- Summary & Search --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
            <div class="rounded-2xl bg-gradient-to-br from-stone-900 via-stone-800 to-amber-900 p-5 text-white shadow-lg">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-200">Total Akun Kasir</p>
                <p class="mt-2 text-2xl font-extrabold">{{ $totalCashiers }} Kasir</p>
                <p class="mt-1 text-xs text-stone-300">Akun aktif untuk portal Kasir POS</p>
            </div>

            <div class="md:col-span-2 rounded-2xl bg-white border border-stone-200/80 p-5 shadow-sm flex flex-col justify-center">
                <form method="GET" action="{{ route('admin.cashiers.index') }}" class="flex flex-col sm:flex-row gap-2">
                    <div class="relative flex-1">
                        <svg class="h-4 w-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari nama atau email/username kasir..."
                               class="w-full min-h-[44px] rounded-xl border border-stone-200 bg-stone-50 pl-10 pr-4 py-2 text-sm focus:border-amber-600 focus:bg-white focus:outline-none">
                    </div>
                    <button type="submit"
                            class="min-h-[44px] rounded-xl bg-stone-900 hover:bg-stone-800 px-5 py-2 text-xs font-bold text-white transition cursor-pointer">
                        Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.cashiers.index') }}"
                           class="min-h-[44px] inline-flex items-center justify-center rounded-xl bg-stone-100 hover:bg-stone-200 px-4 py-2 text-xs font-semibold text-stone-700 transition">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Mobile Cards (< md) --}}
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @forelse ($cashiers as $cashier)
                <div class="rounded-2xl bg-white border border-stone-200/80 p-4 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-stone-900 truncate">{{ $cashier->name }}</h3>
                            <p class="text-xs font-mono text-stone-500 mt-0.5 break-all">{{ $cashier->email }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2.5 py-1 text-[11px] font-bold text-amber-800 shrink-0">
                            Kasir
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs text-stone-500 pt-1">
                        <span>Total Transaksi: <strong class="text-stone-800">{{ $cashier->transactions_count }}</strong></span>
                        <span>Dibuat: {{ $cashier->created_at?->format('d M Y') ?? '-' }}</span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                        <button type="button"
                                @click="openEditById({{ $cashier->id }})"
                                class="min-h-[38px] rounded-xl bg-stone-100 hover:bg-stone-200 px-3.5 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer">
                            Edit / Ubah Sandi
                        </button>

                        <form method="POST"
                              action="{{ route('admin.cashiers.destroy', $cashier) }}"
                              onsubmit="return confirm('Hapus akun kasir {{ addslashes($cashier->name) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="min-h-[38px] rounded-xl bg-rose-50 hover:bg-rose-100 px-3.5 py-1.5 text-xs font-semibold text-rose-700 transition cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white border border-stone-200/80 p-8 text-center text-sm text-stone-500">
                    Belum ada akun kasir yang cocok.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table (md+) --}}
        <div class="hidden md:block rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-amber-50/70 text-xs uppercase text-amber-900 font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Nama Kasir</th>
                            <th class="px-6 py-3.5">Email / Username Login</th>
                            <th class="px-6 py-3.5">Peran</th>
                            <th class="px-6 py-3.5 text-center">Transaksi Diproses</th>
                            <th class="px-6 py-3.5">Tanggal Dibuat</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($cashiers as $cashier)
                            <tr class="hover:bg-amber-50/30 transition">
                                <td class="px-6 py-4 font-bold text-stone-900">{{ $cashier->name }}</td>
                                <td class="px-6 py-4 text-xs font-mono text-stone-700">{{ $cashier->email }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                        Kasir POS
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center font-semibold text-stone-700">
                                    {{ $cashier->transactions_count }} trx
                                </td>
                                <td class="px-6 py-4 text-xs text-stone-500">
                                    {{ $cashier->created_at?->format('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button"
                                            @click="openEditById({{ $cashier->id }})"
                                            class="inline-flex items-center rounded-xl bg-stone-100 hover:bg-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-700 transition cursor-pointer">
                                        Edit / Sandi
                                    </button>

                                    <form method="POST"
                                          action="{{ route('admin.cashiers.destroy', $cashier) }}"
                                          onsubmit="return confirm('Hapus akun kasir {{ addslashes($cashier->name) }}?')"
                                          class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center rounded-xl bg-rose-50 hover:bg-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-stone-500">
                                    Belum ada akun kasir yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Create / Edit Cashier Modal --}}
        <div x-show="modalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div @click.outside="closeModal()"
                 class="w-full max-w-md rounded-3xl bg-white shadow-2xl border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-stone-900 to-amber-900 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold" x-text="isEditing ? 'Edit Akun Kasir' : 'Tambah User Kasir Baru'"></h3>
                        <p class="text-xs text-amber-200/80" x-text="isEditing ? 'Perbarui profil atau ubah kata sandi kasir.' : 'User baru otomatis mendapat peran sebagai Kasir POS.'"></p>
                    </div>
                    <button type="button" @click="closeModal()" class="text-xl leading-none text-stone-300 hover:text-white cursor-pointer">&times;</button>
                </div>

                <form :action="formAction" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Nama Lengkap Kasir <span class="text-rose-500">*</span></label>
                        <input type="text"
                               name="name"
                               x-model="form.name"
                               required
                               placeholder="Contoh: Kasir Shift Sore"
                               class="w-full min-h-[44px] rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2 text-sm text-stone-900 focus:border-amber-600 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5">Email / Username Login <span class="text-rose-500">*</span></label>
                        <input type="text"
                               name="email"
                               x-model="form.email"
                               required
                               placeholder="Contoh: kasir2@inulwijayapigura99"
                               class="w-full min-h-[44px] rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2 text-sm font-mono text-stone-900 focus:border-amber-600 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5">
                            <span x-text="isEditing ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi Login'"></span>
                            <span x-show="!isEditing" class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'"
                                   name="password"
                                   x-model="form.password"
                                   :required="!isEditing"
                                   minlength="6"
                                   placeholder="Minimal 6 karakter"
                                   class="w-full min-h-[44px] rounded-xl border border-stone-300 bg-stone-50 pl-3.5 pr-11 py-2 text-sm text-stone-900 focus:border-amber-600 focus:bg-white focus:outline-none">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-stone-400 hover:text-stone-700 cursor-pointer">
                                <svg x-show="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-4 w-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button"
                                @click="closeModal()"
                                class="min-h-[42px] rounded-xl bg-stone-100 hover:bg-stone-200 px-4 py-2 text-xs font-bold text-stone-700 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="min-h-[42px] rounded-xl bg-gradient-to-r from-amber-700 to-orange-600 hover:from-amber-800 hover:to-orange-700 px-5 py-2 text-xs font-bold text-white shadow transition cursor-pointer">
                            <span x-text="isEditing ? 'Simpan Perubahan' : 'Simpan User Kasir'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    function cashierManager(initialCashiers) {
        return {
            cashiers: initialCashiers || [],
            modalOpen: false,
            isEditing: false,
            showPassword: false,
            formAction: '{{ route("admin.cashiers.store") }}',
            form: {
                id: null,
                name: '',
                email: '',
                password: '',
            },

            openCreate() {
                this.isEditing = false;
                this.showPassword = false;
                this.formAction = '{{ route("admin.cashiers.store") }}';
                this.form = { id: null, name: '', email: '', password: '' };
                this.modalOpen = true;
            },

            openEditById(id) {
                const found = this.cashiers.find(c => Number(c.id) === Number(id));
                if (!found) return;
                this.isEditing = true;
                this.showPassword = false;
                this.formAction = `/admin/cashiers/${found.id}`;
                this.form = {
                    id: found.id,
                    name: found.name || '',
                    email: found.email || '',
                    password: '',
                };
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
            },
        };
    }
</script>
@endsection
