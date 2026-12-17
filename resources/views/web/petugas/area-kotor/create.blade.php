<x-layouts.shell title="Buat Laporan Area Kotor">

<div class="page-header">
    <div>
        <a href="{{ route('petugas.areakotor.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
        <h1 class="page-title mt-1">Buat Laporan Area Kotor</h1>
    </div>
</div>

<div class="section-card" style="max-width:640px">
    <form action="{{ route('petugas.areakotor.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label class="form-label" for="id_area">Area <span class="text-red-500">*</span></label>
            <select name="id_area" id="id_area" class="form-select" required>
                <option value="">— Pilih Area —</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected(old('id_area') == $area->id)>
                        {{ $area->nama_area }} ({{ $area->kode_area }})
                    </option>
                @endforeach
            </select>
            @error('id_area')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="deskripsi_kondisi">Deskripsi Kondisi <span class="text-red-500">*</span></label>
            <textarea name="deskripsi_kondisi" id="deskripsi_kondisi" class="form-input" rows="3" required
                      minlength="10" maxlength="500"
                      placeholder="Jelaskan kondisi area yang perlu perhatian (min. 10 karakter)...">{{ old('deskripsi_kondisi') }}</textarea>
            @error('deskripsi_kondisi')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="prioritas">Prioritas <span class="text-red-500">*</span></label>
            <select name="prioritas" id="prioritas" class="form-select" required>
                <option value="">— Pilih Prioritas —</option>
                <option value="rendah"  @selected(old('prioritas') === 'rendah')>Rendah</option>
                <option value="normal"  @selected(old('prioritas') === 'normal')>Normal</option>
                <option value="tinggi"  @selected(old('prioritas') === 'tinggi')>Tinggi</option>
                <option value="darurat" @selected(old('prioritas') === 'darurat')>Darurat</option>
            </select>
            @error('prioritas')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="foto">Foto Bukti <span class="text-red-500">*</span></label>
            <input type="file" name="foto" id="foto" class="form-input" required
                   accept="image/jpeg,image/png,image/webp">
            <p class="text-xs text-gray-500 mt-1">JPEG/PNG/WEBP, maks. 5 MB</p>
            @error('foto')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary">Simpan Laporan</button>
            <a href="{{ route('petugas.areakotor.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

</x-layouts.shell>
