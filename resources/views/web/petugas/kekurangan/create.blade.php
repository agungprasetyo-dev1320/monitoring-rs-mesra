<x-layouts.shell :title="$pageTitle ?? 'Buat Laporan Kekurangan'">

<div class="page-header">
    <div>
        <a href="{{ route('petugas.kekurangan.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
        <h1 class="page-title mt-1">Buat Laporan Kekurangan</h1>
    </div>
</div>

<div class="section-card" style="max-width:640px">
    <form action="{{ route('petugas.kekurangan.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <x-form-field
            name="nama_item"
            label="Nama Item"
            :required="true"
            placeholder="Contoh: Sarung tangan lateks"
            :value="old('nama_item')"
        />

        <div class="grid grid-cols-2 gap-4 mt-4">
            <x-form-field
                name="jumlah_dibutuhkan"
                label="Jumlah"
                type="number"
                :required="true"
                min="1"
                max="9999"
                :value="old('jumlah_dibutuhkan')"
            />

            <x-form-field
                name="satuan"
                label="Satuan"
                :required="true"
                placeholder="pcs, kotak, liter"
                :value="old('satuan')"
            />
        </div>

        <div class="mt-4">
            <x-form-field
                name="catatan"
                label="Catatan (opsional)"
                type="textarea"
                placeholder="Keterangan tambahan..."
                :rows="2"
                :value="old('catatan')"
            />
        </div>

        <div class="mt-4">
            <label for="foto" class="form-label">
                Foto (opsional, maks. 3)
            </label>
            <input
                type="file"
                id="foto"
                name="foto[]"
                class="form-input"
                multiple
                accept="image/jpeg,image/png,image/webp"
                style="font-size: 16px;"
            >
            <p class="text-xs text-gray-500 mt-1">JPEG/PNG/WEBP, maks. 5 MB per file, maksimal 3 foto</p>
            @error('foto')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
            @error('foto.*')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit" class="btn btn-primary">Simpan Laporan</button>
            <a href="{{ route('petugas.kekurangan.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

</x-layouts.shell>
