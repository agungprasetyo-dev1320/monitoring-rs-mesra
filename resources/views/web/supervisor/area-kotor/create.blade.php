<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.areakotor.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Laporkan Area Kotor</h1>
    </div>

    <div class="section-card">
        <form action="{{ route('supervisor.areakotor.store') }}" method="POST" enctype="multipart/form-data">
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

            <x-form-field name="deskripsi_kondisi" label="Deskripsi Kondisi" type="textarea" :required="true" :value="old('deskripsi_kondisi')" />

            <div class="form-group">
                <label class="form-label" for="prioritas">Prioritas <span class="text-red-500">*</span></label>
                <select name="prioritas" id="prioritas" class="form-select" required>
                    <option value="">— Pilih —</option>
                    <option value="rendah" @selected(old('prioritas') === 'rendah')>Rendah</option>
                    <option value="normal" @selected(old('prioritas') === 'normal')>Normal</option>
                    <option value="tinggi" @selected(old('prioritas') === 'tinggi')>Tinggi</option>
                    <option value="darurat" @selected(old('prioritas') === 'darurat')>Darurat</option>
                </select>
                @error('prioritas')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="id_petugas_ditugaskan">Tugaskan Petugas (opsional)</label>
                <select name="id_petugas_ditugaskan" id="id_petugas_ditugaskan" class="form-select">
                    <option value="">— Tidak ditugaskan —</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}" @selected(old('id_petugas_ditugaskan') == $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
                @error('id_petugas_ditugaskan')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="foto">Foto Bukti <span class="text-red-500">*</span></label>
                <input type="file" name="foto" id="foto" class="form-input"
                    accept="image/jpeg,image/png,image/webp" required style="font-size:16px">
                @error('foto')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="mt-6">
                <button type="submit" class="btn btn-primary">Simpan Laporan</button>
            </div>
        </form>
    </div>

</x-layouts.shell>
