@extends('layouts.app')

@section('title', 'Buku Kas Harian')
@section('page_title', 'Buku Kas Harian')

@section('content')
    @php
        $penjualanTunai = $dataSistem['penjualan_tunai'];
        $penjualanQris = $dataSistem['penjualan_qris'];
        $pengeluaranLaci = $dataSistem['pengeluaran_laci'];
        $statusKas = $kasHariIni->status ?? 'belum_buka';
        $estimasiLaci = $kasHariIni ? $kasHariIni->starting_cash + $penjualanTunai - $pengeluaranLaci : 0;
        $langkahAktif = ['belum_buka' => 1, 'open' => 2, 'closed' => 3][$statusKas];
    @endphp

    <div class="space-y-6 rise">

        {{-- ========== PENANDA LANGKAH ALUR KASIR ========== --}}
        <div class="card card-pad !py-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6 text-[13px]">
                @foreach ([1 => 'Buka kasir (isi modal awal)', 2 => 'Jualan & catat pengeluaran laci', 3 => 'Tutup kasir (hitung uang)'] as $nomor => $label)
                    <div
                        class="flex items-center gap-2.5 {{ $nomor <= $langkahAktif ? 'text-[#1c1410]' : 'text-[#b3a897]' }}">
                        <span
                            class="w-7 h-7 rounded-full flex items-center justify-center font-semibold text-xs shrink-0 {{ $nomor < $langkahAktif ? 'bg-[#1a6b3c] text-white' : ($nomor === $langkahAktif ? 'bg-[#1c1410] text-[#f7f1e6]' : 'bg-[#f4eee2]') }}">
                            {{ $nomor < $langkahAktif ? '✓' : $nomor }}
                        </span>
                        <span class="font-medium">{{ $label }}</span>
                    </div>
                    @if (!$loop->last)
                        <span class="hidden sm:block flex-1 h-px bg-[#e8e0d3]"></span>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- ========== KONDISI 1: KASIR BELUM DIBUKA ========== --}}
        @if ($statusKas === 'belum_buka')
            <div class="card card-pad max-w-xl">
                <h3 class="font-display text-lg font-semibold tracking-tight">Buka kasir hari ini</h3>
                <p class="text-[13px] text-[#8a8179] mt-1">Hitung uang yang ada di laci sebelum mulai berjualan. Angka ini
                    menjadi modal awal.</p>

                <form action="{{ route('buku-kas-harian.buka') }}" method="POST" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[13px] text-[#57504a] mb-1.5">Modal awal di laci (Rp)</label>
                        <input type="text" name="starting_cash" inputmode="numeric" class="field font-semibold tnum"
                            placeholder="Contoh: 200.000" required autofocus oninput="formatThousandsInput(this)">
                        @error('starting_cash')
                            <p class="text-xs text-[#931b13] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-ink w-full py-3.5 text-sm">Buka kasir sekarang</button>
                </form>
            </div>

            {{-- ========== KONDISI 2: KASIR SEDANG BUKA ========== --}}
        @elseif($statusKas === 'open')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                {{-- Kiri: Ringkasan laci real-time + pengeluaran laci --}}
                <div class="lg:col-span-5 space-y-5">
                    <div class="card card-pad">
                        <div class="flex items-center justify-between pb-3 mb-2 border-b border-[#f1ebe0]">
                            <h3 class="font-display text-[17px] font-semibold tracking-tight">Isi laci saat ini</h3>
                            <span class="pill pill-success">Buka sejak
                                {{ $kasHariIni->opened_at?->format('H:i') ?? '-' }}</span>
                        </div>

                        <div class="divide-y divide-[#f1ebe0] text-[13px]">
                            <div class="flex justify-between py-3">
                                <span class="text-[#57504a]">Modal awal</span>
                                <span class="font-semibold tnum">Rp
                                    {{ number_format($kasHariIni->starting_cash, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-3">
                                <span class="text-[#57504a]">+ Penjualan tunai</span>
                                <span class="font-semibold tnum text-[#1a6b3c]">+Rp
                                    {{ number_format($penjualanTunai, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-3">
                                <span class="text-[#57504a]">− Pengeluaran dari laci</span>
                                <span class="font-semibold tnum text-[#931b13]">−Rp
                                    {{ number_format($pengeluaranLaci, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-3">
                                <span class="font-semibold">Seharusnya ada di laci</span>
                                <span class="font-display text-lg font-semibold tnum">Rp
                                    {{ number_format($estimasiLaci, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div
                            class="mt-3 px-3 py-2.5 rounded-[10px] bg-[#f7f2e9] border border-[#e8e0d3] text-xs text-[#57504a]">
                            Penjualan QRIS hari ini <strong class="tnum">Rp
                                {{ number_format($penjualanQris, 0, ',', '.') }}</strong> masuk ke rekening, tidak dihitung
                            di laci.
                        </div>
                    </div>

                    <div class="card card-pad">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h3 class="font-display text-[17px] font-semibold tracking-tight">Pengeluaran dari laci</h3>
                                <p class="text-xs text-[#8a8179] mt-0.5">Contoh: beli gas, es batu, plastik mendadak</p>
                            </div>
                            <button type="button" onclick="bukaModal('modal-pengeluaran-laci')"
                                class="btn-outline !text-[13px] shrink-0">+ Catat</button>
                        </div>

                        <div class="divide-y divide-[#f1ebe0]">
                            @forelse($pengeluaranLaciHariIni as $exp)
                                <div class="flex justify-between items-center gap-3 py-2.5">
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-medium truncate">{{ $exp->item_name }}</p>
                                        <p class="text-xs text-[#8a8179]">{{ $exp->created_at->format('H:i') }} ·
                                            {{ $exp->user->name ?? '-' }}</p>
                                    </div>
                                    <span class="text-[13px] font-semibold tnum shrink-0">−Rp
                                        {{ number_format($exp->amount, 0, ',', '.') }}</span>
                                </div>
                            @empty
                                <p class="text-[13px] text-[#8a8179] text-center py-4">Belum ada uang yang diambil dari
                                    laci.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Kanan: Form tutup kasir --}}
                <div class="lg:col-span-7">
                    <div class="card card-pad">
                        <form action="{{ route('buku-kas-harian.tutup') }}" method="POST" id="closing-form"
                            data-expected="{{ $estimasiLaci }}">
                            @csrf
                            <div class="space-y-5">
                                <div class="pb-3 border-b border-[#f1ebe0]">
                                    <h3 class="font-display text-[17px] font-semibold tracking-tight">Tutup kasir</h3>
                                    <p class="text-xs text-[#8a8179] mt-0.5">Lakukan saat warung selesai. Hitung semua uang
                                        tunai di laci.</p>
                                </div>

                                <div>
                                    <label class="block text-[13px] text-[#57504a] mb-1.5">Uang fisik di laci (Rp)</label>
                                    <input type="text" name="actual_cash" id="actual_cash" inputmode="numeric"
                                        class="field font-semibold tnum" placeholder="Hitung uang di laci" required
                                        oninput="formatThousandsInput(this); hitungSelisihLive()">
                                    @error('actual_cash')
                                        <p class="text-xs text-[#931b13] mt-1.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-[13px] text-[#57504a] mb-1.5">Catatan hari ini</label>
                                    <textarea name="notes" rows="3" class="field" placeholder="Contoh: ramai lancar, ada uang palsu Rp 50.000…"></textarea>
                                </div>

                                <div
                                    class="px-4 py-3.5 rounded-[10px] bg-[#f7f2e9] border border-[#e8e0d3] grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <span class="text-xs text-[#8a8179] block">Seharusnya di laci</span>
                                        <span class="font-display text-[17px] font-semibold tnum">Rp
                                            {{ number_format($estimasiLaci, 0, ',', '.') }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-[#8a8179] block">Uang fisik dihitung</span>
                                        <span class="font-display text-[17px] font-semibold tnum" id="display-actual">Rp
                                            0</span>
                                    </div>
                                    <div class="md:text-right">
                                        <span class="text-xs text-[#8a8179] block">Selisih</span>
                                        <span class="font-display text-[17px] font-semibold"
                                            id="display-discrepancy">-</span>
                                    </div>
                                </div>

                                <button type="submit" class="btn-ink w-full py-3.5 text-sm"
                                    onclick="return confirm('Yakin tutup kasir? Setelah ditutup, data tidak bisa diubah oleh kasir.')">
                                    Simpan &amp; tutup kasir hari ini
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal catat pengeluaran laci --}}
            <div id="modal-pengeluaran-laci"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-200">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="tutupModal('modal-pengeluaran-laci')">
                </div>
                <div class="relative bg-[#fffdf9] rounded-[16px] border border-[#e8e0d3] w-full max-w-md p-7 space-y-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="font-display text-lg font-semibold tracking-tight">Ambil uang dari laci</h3>
                            <p class="text-xs text-[#8a8179] mt-1">Nominal ini akan mengurangi uang yang seharusnya ada di
                                laci.</p>
                        </div>
                        <button type="button" onclick="tutupModal('modal-pengeluaran-laci')" class="icon-btn"
                            aria-label="Tutup">
                            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form action="{{ route('pengeluaran.storeLaci') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[13px] text-[#57504a] mb-1.5">Untuk keperluan apa?</label>
                            <input type="text" name="item_name" class="field"
                                placeholder="Contoh: beli gas LPG 3 kg" required>
                        </div>
                        <div>
                            <label class="block text-[13px] text-[#57504a] mb-1.5">Kategori</label>
                            <select name="category" class="field cursor-pointer" required>
                                <option value="belanja_harian">Belanja Harian (bahan, bumbu)</option>
                                <option value="operasional" selected>Operasional (gas, plastik, es batu)</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[13px] text-[#57504a] mb-1.5">Nominal (Rp)</label>
                            <input type="text" name="amount" inputmode="numeric" class="field font-semibold tnum"
                                placeholder="Contoh: 22.000" required oninput="formatThousandsInput(this)">
                        </div>
                        <div>
                            <label class="block text-[13px] text-[#57504a] mb-1.5">Catatan (opsional)</label>
                            <input type="text" name="notes" class="field"
                                placeholder="Contoh: gas habis jam 2 siang">
                        </div>
                        <button type="submit" class="btn-ink w-full py-3 text-sm">Simpan pengeluaran laci</button>
                    </form>
                </div>
            </div>

            {{-- ========== KONDISI 3: KASIR SUDAH TUTUP ========== --}}
        @else
            <div class="card card-pad flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-xl bg-[#1c1410] text-[#f7f1e6] flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-semibold tracking-tight">Kasir hari ini sudah ditutup</h3>
                        <p class="text-[13px] text-[#8a8179] mt-0.5">
                            Petugas {{ $kasHariIni->user->name ?? '-' }} ·
                            Buka {{ $kasHariIni->opened_at?->format('H:i') ?? '-' }} – Tutup
                            {{ $kasHariIni->closed_at?->format('H:i') ?? '-' }} WIB
                        </p>
                    </div>
                </div>
                <div class="flex gap-4 shrink-0 w-full md:w-auto items-center">
                    <div class="px-4 py-2.5 text-center flex-1 md:flex-none border-l border-[#e8e0d3]">
                        <span class="block text-xs text-[#8a8179]">Uang fisik</span>
                        <span class="font-display text-lg font-semibold tnum">Rp
                            {{ number_format($kasHariIni->actual_cash, 0, ',', '.') }}</span>
                    </div>
                    <div class="px-4 py-2.5 text-center flex-1 md:flex-none border-l border-[#e8e0d3]">
                        <span class="block text-xs text-[#8a8179]">Selisih</span>
                        @if ($kasHariIni->discrepancy == 0)
                            <span class="font-display text-lg font-semibold">Cocok</span>
                        @elseif($kasHariIni->discrepancy > 0)
                            <span class="font-display text-lg font-semibold text-[#7a5c14] tnum">+Rp
                                {{ number_format($kasHariIni->discrepancy, 0, ',', '.') }}</span>
                        @else
                            <span class="font-display text-lg font-semibold text-[#931b13] tnum">−Rp
                                {{ number_format(abs($kasHariIni->discrepancy), 0, ',', '.') }}</span>
                        @endif
                    </div>
                    @if (auth()->user()->role === 'admin')
                        <button type="button" onclick="bukaModal('edit-modal')"
                            class="btn-outline !text-[13px]">Edit</button>
                    @endif
                </div>
            </div>

            {{-- Modal edit (hanya admin) --}}
            @if (auth()->user()->role === 'admin')
                @php $estimasiTersimpan = $kasHariIni->starting_cash + $kasHariIni->system_cash_sales - $kasHariIni->system_expenses; @endphp
                <div id="edit-modal"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-200">
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="tutupModal('edit-modal')"></div>
                    <div
                        class="relative bg-[#fffdf9] rounded-[16px] border border-[#e8e0d3] w-full max-w-lg p-7 space-y-5">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="font-display text-lg font-semibold tracking-tight">Edit buku kas harian</h3>
                                <p class="text-xs text-[#8a8179] mt-1">Tanggal:
                                    {{ \Carbon\Carbon::parse($kasHariIni->date)->translatedFormat('d F Y') }}</p>
                            </div>
                            <button type="button" onclick="tutupModal('edit-modal')" class="icon-btn"
                                aria-label="Tutup">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <div class="px-4 py-3.5 rounded-[10px] bg-[#f7f2e9] border border-[#e8e0d3] space-y-2 text-[13px]">
                            <p class="text-xs text-[#8a8179] mb-1">Data sistem (tidak bisa diubah)</p>
                            <div class="flex justify-between"><span class="text-[#57504a]">Modal awal</span><span
                                    class="font-semibold tnum">Rp
                                    {{ number_format($kasHariIni->starting_cash, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between"><span class="text-[#57504a]">Penjualan tunai</span><span
                                    class="font-semibold tnum">Rp
                                    {{ number_format($kasHariIni->system_cash_sales, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between"><span class="text-[#57504a]">Pengeluaran laci</span><span
                                    class="font-semibold tnum">−Rp
                                    {{ number_format($kasHariIni->system_expenses, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between border-t border-[#e8e0d3] pt-2"><span
                                    class="font-medium">Seharusnya di laci</span><span class="font-semibold tnum">Rp
                                    {{ number_format($estimasiTersimpan, 0, ',', '.') }}</span></div>
                        </div>

                        <form action="{{ route('buku-kas-harian.update', $kasHariIni->id) }}" method="POST"
                            id="edit-kas-form" data-expected="{{ $estimasiTersimpan }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-[13px] text-[#57504a] mb-1.5">Uang fisik di laci (Rp)</label>
                                <input type="text" name="actual_cash" id="edit-actual-cash"
                                    value="{{ number_format($kasHariIni->actual_cash, 0, ',', '.') }}"
                                    class="field font-semibold tnum" required
                                    oninput="formatThousandsInput(this); hitungSelisihEdit()">
                            </div>
                            <div>
                                <label class="block text-[13px] text-[#57504a] mb-1.5">Catatan</label>
                                <textarea name="notes" rows="3" class="field">{{ $kasHariIni->notes }}</textarea>
                            </div>
                            <div
                                class="px-4 py-3 rounded-[10px] bg-[#f7f2e9] border border-[#e8e0d3] flex justify-between items-center">
                                <span class="text-xs text-[#8a8179]">Preview selisih baru</span>
                                <span class="font-display text-[17px] font-semibold"
                                    id="edit-discrepancy-display">-</span>
                            </div>
                            <button type="submit" class="btn-ink w-full py-3 text-sm">Simpan perubahan</button>
                        </form>
                    </div>
                </div>
            @endif
        @endif

        {{-- ========== RIWAYAT TUTUP BUKU ========== --}}
        <div class="space-y-3">
            <h2 class="font-display text-lg font-semibold tracking-tight">Riwayat penutupan kas</h2>
            <div class="table-shell bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[900px]">
                        <thead>
                            <tr>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Tanggal</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Kasir</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Modal awal</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Penjualan tunai</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Pengeluaran laci</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Seharusnya</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Fisik</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Selisih</th>
                                <th class="px-6 py-3.5 text-[11px] font-semibold text-[#7a7268]">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f1ebe0] text-[13px]">
                            @forelse($historyLogs as $log)
                                <tr class="table-row-hover">
                                    <td class="px-6 py-3.5 font-semibold whitespace-nowrap tnum">
                                        {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}</td>
                                    <td class="px-6 py-3.5 font-medium whitespace-nowrap">{{ $log->user->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-3.5 text-[#57504a] whitespace-nowrap tnum">Rp
                                        {{ number_format($log->starting_cash, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3.5 font-medium whitespace-nowrap tnum">
                                        Rp {{ number_format($log->system_cash_sales, 0, ',', '.') }}
                                        <span class="block text-[11px] text-[#8a8179] font-normal">QRIS: Rp
                                            {{ number_format($log->system_qris_sales, 0, ',', '.') }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 whitespace-nowrap tnum">−Rp
                                        {{ number_format($log->system_expenses, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3.5 font-medium whitespace-nowrap tnum">Rp
                                        {{ number_format($log->starting_cash + $log->system_cash_sales - $log->system_expenses, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3.5 font-semibold whitespace-nowrap tnum">Rp
                                        {{ number_format($log->actual_cash, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3.5 whitespace-nowrap">
                                        @if ($log->discrepancy == 0)
                                            <span class="pill pill-success">Cocok</span>
                                        @elseif($log->discrepancy > 0)
                                            <span class="pill pill-warn">Lebih +Rp
                                                {{ number_format($log->discrepancy, 0, ',', '.') }}</span>
                                        @else
                                            <span class="pill pill-danger">Kurang −Rp
                                                {{ number_format(abs($log->discrepancy), 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-[#8a8179] max-w-xs truncate" title="{{ $log->notes }}">
                                        {{ $log->notes ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-[#8a8179] text-sm">Belum ada
                                        riwayat penutupan kas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function formatRupiahJS(number) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(number);
        }

        // Menampilkan teks selisih dengan warna: hijau (cocok), kuning (lebih), merah (kurang)
        function tampilkanSelisih(elemen, selisih) {
            if (selisih === 0) {
                elemen.innerText = 'Cocok';
                elemen.className = 'font-display text-[17px] font-semibold text-[#1a6b3c]';
            } else if (selisih > 0) {
                elemen.innerText = '+' + formatRupiahJS(selisih) + ' (lebih)';
                elemen.className = 'font-display text-[17px] font-semibold text-[#7a5c14]';
            } else {
                elemen.innerText = '−' + formatRupiahJS(Math.abs(selisih)) + ' (kurang)';
                elemen.className = 'font-display text-[17px] font-semibold text-[#931b13]';
            }
        }

        function hitungSelisihLive() {
            const form = document.getElementById('closing-form');
            const seharusnya = parseInt(form.dataset.expected) || 0;
            const fisik = parseInt(document.getElementById('actual_cash').value.replace(/\D/g, '')) || 0;
            document.getElementById('display-actual').innerText = formatRupiahJS(fisik);
            tampilkanSelisih(document.getElementById('display-discrepancy'), fisik - seharusnya);
        }

        function hitungSelisihEdit() {
            const form = document.getElementById('edit-kas-form');
            const seharusnya = parseInt(form.dataset.expected) || 0;
            const fisik = parseInt(document.getElementById('edit-actual-cash').value.replace(/\D/g, '')) || 0;
            tampilkanSelisih(document.getElementById('edit-discrepancy-display'), fisik - seharusnya);
        }

        function bukaModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('opacity-0', 'pointer-events-none');
            document.body.style.overflow = 'hidden';
            if (id === 'edit-modal') {
                hitungSelisihEdit();
            }
        }

        function tutupModal(id) {
            document.getElementById(id).classList.add('opacity-0', 'pointer-events-none');
            document.body.style.overflow = '';
        }
    </script>
@endsection
