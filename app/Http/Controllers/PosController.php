<?php

namespace App\Http\Controllers;

use App\Models\BukuKasHarian;
use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PengaturanToko;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class PosController extends Controller
{
    public function index()
    {
        $kasHariIni = BukuKasHarian::where('date', now()->toDateString())->first();
        if (! $kasHariIni) {
            return redirect()->route('buku-kas-harian.index')
                ->with('error', 'Silakan buka kasir dan isi modal awal terlebih dahulu sebelum memulai transaksi.');
        }
        if ($kasHariIni->status === 'closed') {
            return redirect()->route('buku-kas-harian.index')
                ->with('error', 'Buku kas hari ini sudah ditutup. Transaksi baru tidak dapat dilakukan.');
        }

        // Cache query kategori selama 5 menit untuk kurangi latency ke database remote
        $categories = Cache::remember('pos_categories', 300, function () {
            return Kategori::with(['items' => function ($query) {
                $query->where('is_available', true);
            }])->whereHas('items', function ($query) {
                $query->where('is_available', true);
            })->get();
        });

        return view('pos.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $kasHariIni = BukuKasHarian::where('date', now()->toDateString())
            ->where('status', 'open')
            ->first();
        if (! $kasHariIni) {
            return redirect()->route('buku-kas-harian.index')
                ->with('error', 'Transaksi ditolak! Kasir hari ini belum dibuka atau sudah ditutup.');
        }

        $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,qris',
            'cash_received' => 'required|numeric|min:0',
            'cart' => 'required|array',
            'cart.*.item_id' => 'required|exists:menu,id',
            'cart.*.quantity' => 'required|integer|min:1',
            'cart.*.notes' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $cartItemIds = collect($request->cart)->pluck('item_id')->toArray();

            // FIX #4: SELECT ... FOR UPDATE — mengunci baris item sampai COMMIT
            // sehingga transaksi paralel antre, stok tidak bisa over-sell.
            $items = Menu::whereIn('id', $cartItemIds)->lockForUpdate()->get()->keyBy('id');

            // FIX #3: agregasi qty per item dulu. Tanpa ini, item yang sama muncul
            // di 2 baris keranjang masing-masing bisa lolos cek stok per-baris
            // padahal totalnya lebih besar dari stok.
            $qtyPerItem = collect($request->cart)
                ->groupBy('item_id')
                ->map(fn($rows) => (int) $rows->sum('quantity'));

            $totalAmount = 0;

            foreach ($qtyPerItem as $itemId => $totalQty) {
                $item = $items->get($itemId);

                if (! $item) {
                    throw new \Exception('Item tidak ditemukan.');
                }

                if ($item->stock < $totalQty) {
                    throw new \Exception("Stok untuk menu '{$item->name}' tidak mencukupi! (Tersedia: {$item->stock}, Diminta: {$totalQty})");
                }

                $totalAmount += $item->price * $totalQty;
            }

            $change = $request->cash_received - $totalAmount;

            if ($change < 0 && $request->payment_method === 'cash') {
                throw new \Exception('Uang pembayaran kurang dari total tagihan!');
            }
            // FIX #7: nomor invoice 6 digit + retry otomatis jika tabrakan UNIQUE
            $order = null;

            for ($attempt = 1; $attempt <= 5; $attempt++) {
                try {
                    $order = Pesanan::create([
                        'invoice_number' => 'INV-' . date('ymd') . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                        'user_id' => Auth::id(),
                        'customer_name' => $request->customer_name,
                        'total_amount' => $totalAmount,
                        'payment_method' => $request->payment_method,
                        'cash_received' => $request->payment_method === 'qris' ? $totalAmount : $request->cash_received,
                        'change' => $request->payment_method === 'qris' ? 0 : $change,
                        'status' => 'success',
                    ]);
                    break;
                } catch (QueryException $e) {
                    // Bukan error duplikat? Lempar ulang agar tertangani oleh catch luar
                    if (! in_array($e->errorInfo[1] ?? null, [1062, 23505], true)) {
                        throw $e;
                    }
                }

                if (! $order) {
                    throw new \Exception('Gagal membuat nomor invoice setelah 5 percobaan.');
                }
            }

            $orderDetails = [];
            foreach ($request->cart as $cartItem) {
                $item = $items->get($cartItem['item_id']);

                $orderDetails[] = [
                    'order_id' => $order->id,
                    'item_id' => $item->id,
                    'quantity' => $cartItem['quantity'],
                    'price' => $item->price,
                    'subtotal' => $item->price * $cartItem['quantity'],
                    'notes' => $cartItem['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $item->decrement('stock', $cartItem['quantity']);
            }

            DetailPesanan::insert($orderDetails);

            DB::commit();

            Cache::forget('pos_categories');

            return redirect()->route('pos.index')->with([
                'success' => 'Transaksi sukses! Kembalian: Rp ' . number_format($order->change, 0, ',', '.'),
                'order_id' => $order->id,
            ]);
        } catch (QueryException $e) {
            DB::rollBack();

            Log::error('checkout gagal (database)', [
                'messege' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return back()->with('error', 'Terjadi kesalahan sistem saat memproses transaksi. Coba lagi atau hubungi Administrator.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal memproses transaksi: ' . $e->getMessage());
        }
    }

    public function struk(int $id)
    {
        $order = Pesanan::with([
            'orderDetails.item' => fn ($query) => $query->withTrashed(),
            'user' => fn ($query) => $query->withTrashed(),
        ])->findOrFail($id);

        $toko = PengaturanToko::ambil();

        return view('pos.struk', compact('order', 'toko'));
    }
}
