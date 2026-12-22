<?php

namespace App\Http\Controllers;

use App\Models\PengaturanToko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PengaturanTokoController extends Controller
{
    public function edit(): View
    {
        $toko = PengaturanToko::ambil();

        return view('pengaturan_toko.edit', compact('toko'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:100',
            'store_address' => 'nullable|string|max:255',
            'store_phone' => 'nullable|string|max:30',
            'receipt_footer' => 'nullable|string|max:255',
        ]);

        $toko = PengaturanToko::ambil();
        $toko->update($validated);

        Cache::forget('pengaturan_toko');

        return redirect()->route('pengaturan-toko.edit')
            ->with('success', 'Pengaturan profil warung & struk berhasil diperbarui.');
    }
}
