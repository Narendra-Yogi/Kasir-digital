<?php

namespace App\Http\Controllers;

use App\Models\BukuKasHarian;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BukuKasHarianController extends Controller
{
    /**
     * Tampilan Log Buku Kas Harian
     */
    public function index()
    {
        $today = now()->toDateString();

        $kasHariIni = BukuKasHarian::with(['user' => fn($query) => $query->withTrashed()])
            ->where('date', $today)
            ->first();

        $historyLogs = BukuKasHarian::with(['user' => fn($query) => $query->withTrashed()])
            ->where('status', 'closed')
            ->latest('date')
            ->get();

        // Data real-time sistem hari ini (penjualan tunai, QRIS, pengeluaran laci)
        $dataSistem = $this->hitungDataSistem($today, $kasHariIni?->opened_at);

        // Daftar pengeluaran yang diambil dari laci kasir hari ini
        $pengeluaranLaciHariIni = Pengeluaran::with('user')
            ->whereDate('date', $today)
            ->where('sumber_dana', 'laci_kasir')
            ->when($kasHariIni?->opened_at, fn($query, $openedAt) => $query->where('created_at', '>=', $openedAt))
            ->latest()
            ->get();

        return View('buku_kas_harian.index', compact(
            'kasHariIni',
            'historyLogs',
            'dataSistem',
            'pengeluaranLaciHariIni',
            'today'
        ));
    }

    /**
     * Pagi hari: kasir membuka laci dan mengisi modal awal.
     */
    public function buka(Request $request): RedirectResponse
    {
        $today = now()->toDateString();

        if (BukuKasHarian::where('date', $today)->exists()) {
            return back()->with('error', 'Kasir hari ini sudah dibuka sebelumnya.');
        }

        $request->merge([
            'starting_cash' => str_replace('.', '', (string) $request->starting_cash),
        ]);

        $request->validate([
            'starting_cash' => 'required|numeric|min:0',
        ]);

        BukuKasHarian::create([
            'date' => $today,
            'user_id' => $request->user()->id,
            'status' => 'open',
            'starting_cash' => (int) $request->starting_cash,
            'opened_at' => now(),
        ]);

        return redirect()->route('buku-kas-harian.index')->with('success', 'Kasir berhasil dibuka. Selamat berjualan!');
    }

    /**
     * Malam hari: kasir menghitung uang fisik di laci dan menutup buku.
     */
    public function tutup(Request $request): RedirectResponse
    {
        $today = now()->toDateString();
        $kasHariIni = BukuKasHarian::where('date', $today)->first();
        if (! $kasHariIni) {
            return back()->with('error', 'Kasir hari ini belum dibuka. Silakan buka kasir terlebih dahulu.');
        }
        if ($kasHariIni->status === 'closed') {
            return back()->with('error', 'Buku kas hari ini sudah ditutup sebelumnya.');
        }
        $request->merge([
            'actual_cash' => str_replace('.', '', (string) $request->actual_cash),
        ]);
        $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);
        // Hitung ulang data sistem di server (tidak percaya angka dari browser)
        $dataSistem = $this->hitungDataSistem($today, $kasHariIni->opened_at);

        // Rumus: uang yang seharusnya ada di laci
        $expectedCash = $kasHariIni->starting_cash
            + $dataSistem['penjualan_tunai']
            - $dataSistem['pengeluaran_laci'];

        $actualCash = (int) $request->actual_cash;

        $kasHariIni->update([
            'status' => 'closed',
            'user_id' => $request->user()->id,
            'system_cash_sales' => $dataSistem['penjualan_tunai'],
            'system_qris_sales' => $dataSistem['penjualan_qris'],
            'system_expenses' => $dataSistem['pengeluaran_laci'],
            'actual_cash' => $actualCash,
            'discrepancy' => $actualCash - $expectedCash,
            'closed_at' => now(),
            'notes' => $request->notes,
        ]);

        return redirect()->route('buku-kas-harian.index')->with('success', 'Buku kas harian berhasil ditutup dan disimpan dengan aman.');
    }

    /**
     * Update data tutup buku kasir (hanya admin).
     * Hanya bisa mengubah actual_cash dan notes; discrepancy dihitung ulang.
     */
    public function update(Request $request, BukuKasHarian $bukuKasHarian): RedirectResponse
    {
        if ($bukuKasHarian->status !== 'closed') {
            return back()->with('error', 'Buku kas yang masih buka tidak bisa diedit. Tutup kasir terlebih dahulu.');
        }
        // Bersihkan tanda titik ribuan dari input uang aktual
        $request->merge([
            'actual_cash' => str_replace('.', '', (string) $request->actual_cash),
        ]);
        $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);
        // Hitung ulang expected_cash dari data sistem yang sudah tersimpan
        $expectedCash = $bukuKasHarian->starting_cash
            + $bukuKasHarian->system_cash_sales
            - $bukuKasHarian->system_expenses;

        $actualCash = (int) $request->actual_cash;

        $bukuKasHarian->update([
            'actual_cash' => $actualCash,
            'discrepancy' => $actualCash - $expectedCash,
            'notes' => $request->notes,
        ]);

        return redirect()->route('buku-kas-harian.index')->with('success', 'Data buku kas harian berhasil diperbarui.');
    }

    /**
     * Menghitung data keuangan sistem untuk satu tanggal.
     * Pengeluaran yang dihitung HANYA yang sumber dananya dari laci kasir.
     *
     * @return array{penjualan_tunai: int, penjualan_qris: int, pengeluaran_laci: int}
     */
    private function hitungDataSistem(string $tanggal, $openedAt = null): array
    {
        $penjualan = Pesanan::sukses()
            ->perTanggal($tanggal)
            ->when($openedAt, fn($query) => $query->where('created_at', '>=', $openedAt))
            ->selectRaw('payment_method, SUM(total_amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');
        $pengeluaranLaci = Pengeluaran::whereDate('date', $tanggal)
            ->where('sumber_dana', 'laci_kasir')
            ->when($openedAt, fn($query) => $query->where('created_at', '>=', $openedAt))
            ->sum('amount');
        return [
            'penjualan_tunai' => (int) ($penjualan['cash'] ?? 0),
            'penjualan_qris' => (int) ($penjualan['qris'] ?? 0),
            'pengeluaran_laci' => (int) $pengeluaranLaci,
        ];
    }
}
