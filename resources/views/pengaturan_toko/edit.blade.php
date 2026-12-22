@extends('layouts.app')

@section('title', 'Pengaturan Struk')
@section('page_title', 'Pengaturan profil warung & struk')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 rise">
    {{-- Form Pengaturan --}}
    <div class="lg:col-span-2 card card-pad">
        <h3 class="font-display text-lg font-semibold tracking-tight">Identitas Warung di Struk</h3>
        <p class="text-[13px] text-[#8a8179] mt-0.5 mb-5">Informasi ini akan otomatis tercetak pada struk belanja pelanggan.</p>

        <form action="{{ route('pengaturan-toko.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-[13px] font-medium text-[#57504a] mb-1.5">Nama Warung / Toko <span class="text-[#931b13]">*</span></label>
                <input type="text" name="store_name" id="inputStoreName" value="{{ old('store_name', $toko->store_name) }}"
                    class="field" placeholder="Contoh: GEPREK LEGEND" required oninput="updatePreview()">
                @error('store_name') <p class="text-xs text-[#931b13] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[13px] font-medium text-[#57504a] mb-1.5">Alamat Warung</label>
                <input type="text" name="store_address" id="inputStoreAddress" value="{{ old('store_address', $toko->store_address) }}"
                    class="field" placeholder="Contoh: Jl. Raya Kuliner No. 1" oninput="updatePreview()">
                @error('store_address') <p class="text-xs text-[#931b13] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[13px] font-medium text-[#57504a] mb-1.5">Nomor Telepon / WhatsApp</label>
                <input type="text" name="store_phone" id="inputStorePhone" value="{{ old('store_phone', $toko->store_phone) }}"
                    class="field" placeholder="Contoh: 0812-3456-7890" oninput="updatePreview()">
                @error('store_phone') <p class="text-xs text-[#931b13] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[13px] font-medium text-[#57504a] mb-1.5">Catatan Bawah Struk (Footer)</label>
                <input type="text" name="receipt_footer" id="inputReceiptFooter" value="{{ old('receipt_footer', $toko->receipt_footer) }}"
                    class="field" placeholder="Contoh: Terima Kasih Atas Kunjungan Anda!" oninput="updatePreview()">
                @error('receipt_footer') <p class="text-xs text-[#931b13] mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-ink px-6 py-2.5 text-sm cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    {{-- Live Preview Struk --}}
    <div class="card card-pad flex flex-col items-center">
        <p class="text-xs font-semibold text-[#8a8179] uppercase tracking-wider mb-4 self-start">Pratinjau Struk (58mm)</p>
        <div class="w-[230px] bg-white border border-[#e8e0d3] rounded-lg p-4 font-mono text-[11px] text-black shadow-sm">
            <div class="text-center">
                <p id="previewStoreName" class="font-bold text-sm uppercase">{{ $toko->store_name }}</p>
                <p id="previewStoreAddress" class="text-[10px] mt-0.5 {{ $toko->store_address ? '' : 'hidden' }}">{{ $toko->store_address }}</p>
                <p id="previewStorePhone" class="text-[10px] {{ $toko->store_phone ? '' : 'hidden' }}">Telp: {{ $toko->store_phone }}</p>
            </div>
            <hr class="border-t border-dashed border-black my-2.5">
            <p class="text-[10px]">INV : INV-261222-000001</p>
            <p class="text-[10px]">TGL : {{ now()->format('d/m/Y H:i') }}</p>
            <p class="text-[10px]">KASIR: {{ auth()->user()->name }}</p>
            <hr class="border-t border-dashed border-black my-2.5">
            <p class="font-bold">Paket Geprek Dada</p>
            <div class="flex justify-between"><span>1x 20.000</span><span>20.000</span></div>
            <hr class="border-t border-dashed border-black my-2.5">
            <div class="flex justify-between font-bold"><span>TOTAL</span><span>Rp 20.000</span></div>
            <hr class="border-t border-dashed border-black my-2.5">
            <p id="previewReceiptFooter" class="text-center text-[10px]">{{ $toko->receipt_footer }}</p>
        </div>
    </div>
</div>

<script>
    function updatePreview() {
        const name = document.getElementById('inputStoreName').value.trim();
        const address = document.getElementById('inputStoreAddress').value.trim();
        const phone = document.getElementById('inputStorePhone').value.trim();
        const footer = document.getElementById('inputReceiptFooter').value.trim();

        document.getElementById('previewStoreName').textContent = name || 'NAMA WARUNG';

        const addrEl = document.getElementById('previewStoreAddress');
        addrEl.textContent = address;
        addrEl.classList.toggle('hidden', !address);

        const phoneEl = document.getElementById('previewStorePhone');
        phoneEl.textContent = 'Telp: ' + phone;
        phoneEl.classList.toggle('hidden', !phone);

        document.getElementById('previewReceiptFooter').textContent = footer;
    }
</script>
@endsection