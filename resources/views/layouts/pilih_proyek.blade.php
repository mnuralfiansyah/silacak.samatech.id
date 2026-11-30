{{-- Pilihan proyek di navbar. Hanya untuk superadmin semua proyek. --}}
@php
    $proyekAktif = \App\Support\ProyekAktif::proyek();
    $daftarProyek = \App\Models\Proyek::query()
        ->orderByRaw("case when status = 'aktif' then 0 else 1 end")
        ->orderBy('kode')
        ->get();
@endphp
<li class="nav-item dropdown">
    <a class="nav-link font-weight-bold {{ $proyekAktif ? 'text-dark' : 'text-success' }}" data-toggle="dropdown" href="#"
        aria-label="Pilih proyek" title="Pilih proyek">
        @if ($proyekAktif)
            <i class="fas fa-circle mr-1" style="font-size:.6rem;vertical-align:middle;color:{{ $proyekAktif->warna ?: '#3d9970' }}"></i>
            {{ $proyekAktif->namaTampil() }}
        @else
            <i class="fas fa-layer-group mr-1"></i> Semua Proyek
        @endif
        <i class="fas fa-caret-down ml-1"></i>
    </a>
    <div class="dropdown-menu dropdown-menu-lg">
        <span class="dropdown-item dropdown-header">Lihat data sebagai</span>
        <div class="dropdown-divider"></div>
        <form action="{{ route('proyek.pilih') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" name="proyek_id" value="" class="dropdown-item {{ $proyekAktif ? '' : 'active' }}">
                <i class="fas fa-layer-group mr-2"></i> Semua Proyek
                <span class="float-right text-muted text-sm">{{ $daftarProyek->count() }} proyek</span>
            </button>
            <div class="dropdown-divider"></div>
            @foreach ($daftarProyek as $p)
                <button type="submit" name="proyek_id" value="{{ $p->id }}"
                    class="dropdown-item {{ $proyekAktif && $proyekAktif->id === $p->id ? 'active' : '' }}">
                    <i class="fas fa-circle mr-2" style="font-size:.6rem;vertical-align:middle;color:{{ $p->warna ?: '#3d9970' }}"></i>
                    {{ $p->namaTampil() }}
                    <span class="float-right text-muted text-sm">{{ \App\Models\Proyek::STATUS[$p->status] ?? $p->status }}</span>
                </button>
            @endforeach
        </form>
        <div class="dropdown-divider"></div>
        <a href="{{ route('proyek.index') }}" class="dropdown-item dropdown-footer">Kelola Proyek</a>
    </div>
</li>
