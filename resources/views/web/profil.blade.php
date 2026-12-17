<x-layouts.shell title="Profil Saya">

@php $pageTitle = 'Profil Saya'; @endphp


    <div class="section-card max-w-xl">
        <h2 class="text-base font-semibold text-gray-800 mb-4">Informasi Profil</h2>

        <dl class="space-y-4">
            <div>
                <dt class="form-label">Nama Lengkap</dt>
                <dd class="form-input bg-gray-50 cursor-default">{{ $user->nama_lengkap }}</dd>
            </div>
            <div>
                <dt class="form-label">Email</dt>
                <dd class="form-input bg-gray-50 cursor-default">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="form-label">Peran</dt>
                <dd class="mt-1">
                    <x-status-pill :value="$user->peran" />
                </dd>
            </div>
            <div>
                <dt class="form-label">Nomor Telepon</dt>
                <dd class="form-input bg-gray-50 cursor-default">
                    {{ $user->nomor_telepon ?? '-' }}
                </dd>
            </div>
            <div>
                <dt class="form-label">Status</dt>
                <dd class="mt-1">
                    <x-status-pill :value="$user->status_aktif ? 'aktif' : 'nonaktif'" />
                </dd>
            </div>
        </dl>
    </div>

</x-layouts.shell>
