<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.petugas.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Tambah Petugas</h1>
    </div>

    <div class="section-card">
        <form action="{{ route('supervisor.petugas.store') }}" method="POST">
            @csrf
            <x-form-field name="nama_lengkap" label="Nama Lengkap" :required="true" :value="old('nama_lengkap')" />
            <x-form-field name="email" label="Email" type="email" :required="true" :value="old('email')" />
            <x-form-field name="password" label="Password" type="password" :required="true" />
            <x-form-field name="nomor_telepon" label="Nomor Telepon" :value="old('nomor_telepon')" />
            <div class="mt-6">
                <button type="submit" class="btn btn-primary">Simpan Petugas</button>
            </div>
        </form>
    </div>

</x-layouts.shell>
