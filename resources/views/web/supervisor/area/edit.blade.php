<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.area.show', $area) }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Edit Area</h1>
    </div>

    <div class="section-card">
        <form action="{{ route('supervisor.area.update', $area) }}" method="POST">
            @csrf
            @method('PUT')
            <x-form-field name="kode_area" label="Kode Area" :required="true" :value="old('kode_area', $area->kode_area)" />
            <x-form-field name="nama_area" label="Nama Area" :required="true" :value="old('nama_area', $area->nama_area)" />
            <x-form-field name="jenis_area" label="Jenis Area" :required="true" :value="old('jenis_area', $area->jenis_area)" />
            <x-form-field name="lokasi" label="Lokasi (opsional)" :value="old('lokasi', $area->lokasi)" />
            <div class="mt-6">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

</x-layouts.shell>
