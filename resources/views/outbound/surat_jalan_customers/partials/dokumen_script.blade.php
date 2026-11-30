{{-- Script pratinjau dokumen tambahan (gambar & PDF) --}}
<script>
    (function() {
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('dokumen-tambahan-modal');
            if (!modal) return;

            const titleEl = document.getElementById('dokumen-tambahan-modal-title');
            const imageEl = document.getElementById('dokumen-tambahan-modal-image');
            const frameEl = document.getElementById('dokumen-tambahan-modal-frame');
            const openEl = document.getElementById('dokumen-tambahan-modal-open');
            const downloadEl = document.getElementById('dokumen-tambahan-modal-download');

            function openModal(src, type, title) {
                titleEl.textContent = title || 'Pratinjau Dokumen';
                openEl.href = src;
                downloadEl.href = src;
                downloadEl.setAttribute('download', title || '');

                if (type === 'pdf') {
                    imageEl.hidden = true;
                    imageEl.removeAttribute('src');
                    frameEl.src = src;
                    frameEl.hidden = false;
                } else {
                    frameEl.hidden = true;
                    frameEl.removeAttribute('src');
                    imageEl.src = src;
                    imageEl.alt = title || '';
                    imageEl.hidden = false;
                }

                modal.hidden = false;
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }

            function closeModal() {
                modal.hidden = true;
                modal.setAttribute('aria-hidden', 'true');
                frameEl.removeAttribute('src');
                imageEl.removeAttribute('src');
                document.body.style.overflow = '';
            }

            document.addEventListener('click', function(e) {
                const trigger = e.target.closest('[data-doc-open]');
                if (trigger) {
                    e.preventDefault();
                    openModal(
                        trigger.getAttribute('data-src'),
                        trigger.getAttribute('data-type'),
                        trigger.getAttribute('data-title')
                    );
                    return;
                }

                if (e.target.closest('[data-doc-close]')) {
                    e.preventDefault();
                    closeModal();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !modal.hidden) {
                    closeModal();
                }
            });
        });
    })();
</script>
