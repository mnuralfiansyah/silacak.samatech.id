{{-- Tombol Template & Import di halaman index master data. $rute: awalan nama rute, mis. "vendors". --}}
@can('view.' . $rute)
    <a href="{{ route($rute . '.template') }}" class="btn btn-outline-secondary btn-sm mr-2" title="Download template Excel untuk import">
        <i class="fas fa-file-download"></i> Template
    </a>
@endcan
@can('create.' . $rute)
    <a href="{{ route($rute . '.import') }}" class="btn btn-warning btn-sm mr-2">
        <i class="fas fa-file-upload"></i> Import Excel
    </a>
@endcan
