<x-layouts.shell title="">

<div class="page-header">
        <a href="{{ route('supervisor.petugas.index') }}" class="btn btn-sm btn-secondary mb-4">&larr; Kembali</a>
        <h1 class="page-title">Edit Petugas</h1>
    </div>

    {{-- Form ubah data --}}
    <div class="section-card mb-6">
        <h2 class="section-title">Data Petugas</h2>
        <form action="{{ route('supervisor.petugas.update', $petugas) }}" method="POST">
            @csrf
            @method('PUT')
            <x-form-field name="nama_lengkap" label="Nama Lengkap" :required="true" :value="old('nama_lengkap', $petugas->nama_lengkap)" />
            <x-form-field name="email" label="Email" type="email" :required="true" :value="old('email', $petugas->email)" />
            <x-form-field name="nomor_telepon" label="Nomor Telepon" :value="old('nomor_telepon', $petugas->nomor_telepon)" />
            <div class="mt-6">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    {{-- Form reset password --}}
    <div class="section-card">
        <h2 class="section-title">Reset Password</h2>
        <form action="{{ route('supervisor.petugas.reset', $petugas) }}" method="POST">
            @csrf
            @method('PATCH')
            <x-form-field name="password" label="Password Baru" type="password" :required="true" />
            <x-form-field name="password_confirmation" label="Konfirmasi Password" type="password" :required="true" />
            <div class="mt-6">
                <button type="submit" class="btn btn-secondary">Reset Password</button>
            </div>
        </form>
    </div>

</x-layouts.shell>
