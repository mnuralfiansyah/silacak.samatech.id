{{-- Modal pratinjau dokumen tambahan (gambar & PDF) --}}
<div class="doc-modal" id="dokumen-tambahan-modal" role="dialog" aria-modal="true"
    aria-labelledby="dokumen-tambahan-modal-title" hidden>
    <div class="doc-modal-backdrop" data-doc-close></div>
    <div class="doc-modal-dialog" role="document">
        <div class="doc-modal-header">
            <h4 class="doc-modal-title" id="dokumen-tambahan-modal-title">Pratinjau Dokumen</h4>
            <button type="button" class="doc-modal-close" data-doc-close aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="doc-modal-body">
            <img id="dokumen-tambahan-modal-image" class="doc-modal-image" src="" alt="" hidden>
            <iframe id="dokumen-tambahan-modal-frame" class="doc-modal-frame" src="" title="Pratinjau PDF"
                hidden></iframe>
        </div>
        <div class="doc-modal-footer">
            <a id="dokumen-tambahan-modal-open" class="btn btn-outline-secondary btn-sm" href="#" target="_blank"
                rel="noopener">
                <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
            </a>
            <a id="dokumen-tambahan-modal-download" class="btn btn-primary btn-sm" href="#" download>
                <i class="fas fa-download"></i> Unduh
            </a>
        </div>
    </div>
</div>
