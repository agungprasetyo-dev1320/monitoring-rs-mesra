<x-layouts.shell title="Buat Penugasan">

<div class="page-header">
    <div>
        <a href="{{ route('supervisor.penugasan.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
        <h1 class="page-title mt-1">Buat Penugasan Baru</h1>
    </div>
</div>

<div class="section-card" style="max-width:640px">
    <form action="{{ route('supervisor.penugasan.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label class="form-label">Petugas <span class="text-red-500">*</span></label>
            <select name="id_petugas" class="form-select" required>
                <option value="">— Pilih Petugas —</option>
                @foreach ($petugasList as $p)
                    <option value="{{ $p->id }}" @selected(old('id_petugas') == $p->id)>{{ $p->nama_lengkap }}</option>
                @endforeach
            </select>
            @error('id_petugas')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="form-group">
            <label class="form-label">Area <span class="text-red-500">*</span></label>
            <select name="id_area" class="form-select" required>
                <option value="">— Pilih Area —</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected(old('id_area') == $area->id)>
                        {{ $area->nama_area }} &mdash; {{ $area->kode_area }}
                    </option>
                @endforeach
            </select>
            @error('id_area')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="form-group">
            <label class="form-label">Tanggal Tugas <span class="text-red-500">*</span></label>
            <input type="date" name="tanggal_tugas" class="form-input" required value="{{ old('tanggal_tugas') }}">
            @error('tanggal_tugas')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="form-group">
                <label class="form-label">Jam Mulai <span class="text-red-500">*</span></label>
                <input type="time" name="jam_mulai_rencana" class="form-input" required value="{{ old('jam_mulai_rencana') }}">
                @error('jam_mulai_rencana')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label class="form-label">Jam Selesai <span class="text-red-500">*</span></label>
                <input type="time" name="jam_selesai_rencana" class="form-input" required value="{{ old('jam_selesai_rencana') }}">
                @error('jam_selesai_rencana')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Instruksi (opsional)</label>
            <textarea name="instruksi" class="form-input" rows="3" maxlength="1000"
                      placeholder="Instruksi tambahan untuk petugas...">{{ old('instruksi') }}</textarea>
            @error('instruksi')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        @error('duplikat')<p class="text-red-600 text-sm mb-4 p-3 bg-red-50 rounded-lg">{{ $message }}</p>@enderror
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary">Simpan Penugasan</button>
            <a href="{{ route('supervisor.penugasan.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

</x-layouts.shell>
