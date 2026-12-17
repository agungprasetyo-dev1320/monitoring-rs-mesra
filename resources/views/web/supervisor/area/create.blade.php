<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.area.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Tambah Area</h1>
    </div>

    <div class="section-card">
        <form action="{{ route('supervisor.area.store') }}" method="POST">
            @csrf
            <x-form-field name="kode_area" label="Kode Area" :required="true" :value="old('kode_area')" />
            <x-form-field name="nama_area" label="Nama Area" :required="true" :value="old('nama_area')" />
            <x-form-field name="jenis_area" label="Jenis Area" :required="true" :value="old('jenis_area')" />
            <x-form-field name="lokasi" label="Lokasi (opsional)" :value="old('lokasi')" />
            <div class="mt-6">
                <button type="submit" class="btn btn-primary">Simpan Area</button>
            </div>
        </form>
    </div>

</x-layouts.shell>
