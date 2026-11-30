{{-- Style bersama untuk grid & modal pratinjau dokumen tambahan --}}
<style>
    .doc-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 14px;
    }

    .doc-card {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
        display: flex;
        flex-direction: column;
    }

    .doc-thumb {
        position: relative;
        display: block;
        width: 100%;
        height: 150px;
        padding: 0;
        border: 0;
        background: #f4f6f9;
        cursor: pointer;
        overflow: hidden;
    }

    .doc-thumb.doc-thumb-static {
        cursor: default;
    }

    .doc-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .doc-thumb-pdf {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #dc3545;
        gap: 6px;
    }

    .doc-thumb-pdf i {
        font-size: 42px;
    }

    .doc-thumb-pdf span {
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 1px;
    }

    .doc-thumb-zoom {
        position: absolute;
        right: 8px;
        bottom: 8px;
        background: rgba(0, 0, 0, .55);
        color: #fff;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
    }

    .doc-meta {
        padding: 8px 10px 10px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .doc-name {
        font-size: 13px;
        font-weight: 600;
        word-break: break-word;
        line-height: 1.25;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .doc-sub {
        font-size: 11px;
        color: #6c757d;
    }

    .doc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 4px;
    }

    .doc-actions .btn {
        font-size: 11px;
        padding: 2px 6px;
        line-height: 1.4;
    }

    .doc-modal {
        position: fixed;
        inset: 0;
        z-index: 2050;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .doc-modal[hidden] {
        display: none;
    }

    .doc-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, .7);
    }

    .doc-modal-dialog {
        position: relative;
        background: #fff;
        border-radius: 8px;
        width: 100%;
        max-width: 960px;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .doc-modal-header,
    .doc-modal-footer {
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .doc-modal-header {
        border-bottom: 1px solid #dee2e6;
    }

    .doc-modal-footer {
        border-top: 1px solid #dee2e6;
    }

    .doc-modal-title {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
        word-break: break-word;
    }

    .doc-modal-close {
        border: 0;
        background: transparent;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        color: #6c757d;
    }

    .doc-modal-body {
        padding: 10px;
        overflow: auto;
        background: #f4f6f9;
        flex: 1 1 auto;
        min-height: 240px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .doc-modal-image {
        max-width: 100%;
        max-height: 78vh;
        display: block;
        margin: 0 auto;
    }

    .doc-modal-frame {
        width: 100%;
        height: 78vh;
        border: 0;
        background: #fff;
    }

    @media (max-width: 576px) {
        .doc-grid {
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        }

        .doc-modal-frame {
            height: 65vh;
        }
    }
</style>
