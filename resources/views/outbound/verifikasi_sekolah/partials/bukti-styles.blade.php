@once
@push('css')
<style>
  .receipt-rose { --receipt-ink:#9f2846; --receipt-bg:#fff1f4; --receipt-line:#f5cad4; }
  .receipt-amber { --receipt-ink:#855306; --receipt-bg:#fff8e6; --receipt-line:#f3dfa4; }
  .receipt-emerald { --receipt-ink:#116149; --receipt-bg:#ecfdf5; --receipt-line:#b8e6d2; }
  .receipt-badge { display:inline-flex; align-items:center; gap:.4rem; padding:.4rem .65rem; border-radius:999px; border:1px solid var(--receipt-line); background:var(--receipt-bg); color:var(--receipt-ink); font-size:.78rem; font-weight:600; white-space:nowrap; }
  .receipt-summary { display:flex; justify-content:space-between; align-items:center; height:100%; padding:1.25rem; border:1px solid var(--receipt-line); border-radius:14px; background:var(--receipt-bg); color:var(--receipt-ink); transition:box-shadow .15s; }
  .receipt-summary:hover, .receipt-summary:focus { color:var(--receipt-ink); text-decoration:none; box-shadow:0 3px 12px #15223816; outline:2px solid var(--receipt-ink); outline-offset:2px; }
  .receipt-summary.is-active { box-shadow:inset 0 0 0 2px var(--receipt-ink); }
  .receipt-summary-number { font-size:2rem; font-weight:700; line-height:1.2; margin:.4rem 0; }
  .receipt-summary-icon { display:grid; place-items:center; width:48px; height:48px; border-radius:14px; background:#ffffffb3; font-size:1.35rem; flex-shrink:0; }
  .receipt-file { display:block; height:100%; border:1px solid #dfe6ed; border-radius:10px; overflow:hidden; color:#334155; background:#fff; }
  .receipt-file:hover { text-decoration:none; border-color:#3182ce; }
  .receipt-file img, .receipt-file-pdf { width:100%; height:135px; object-fit:cover; background:#f1f5f9; }
  .receipt-file-pdf { display:flex; align-items:center; justify-content:center; color:#9f2846; font-size:2rem; }
  .receipt-file-name { display:block; padding:.6rem; font-size:.8rem; overflow-wrap:anywhere; }
  .receipt-upload { padding:1rem; border:1px dashed #aabdd0; border-radius:10px; background:#f8fafc; }
  .receipt-file .document-image-preview { width:100%; height:280px; object-fit:contain; background:#f1f5f9; }
  .document-pdf-preview { display:block; width:100%; height:380px; border:0; background:#f1f5f9; }
  .document-selection-preview:empty { display:none; }
  .verification-tabs .nav-link { font-weight:600; padding:.85rem 1rem; }
  @media(max-width:576px) { .document-pdf-preview { height:320px; } }
</style>
@endpush
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.document-preview-input').forEach(function (input) {
    const preview = document.getElementById(input.dataset.previewTarget);
    let urls = [];
    function clearPreview() {
      if (preview) preview.replaceChildren();
      urls.forEach(url => URL.revokeObjectURL(url));
      urls = [];
    }
    window.addEventListener('pagehide', clearPreview);
    input.form?.addEventListener('reset', function () { clearPreview(); input.setCustomValidity(''); });
    input.addEventListener('change', function () {
      clearPreview();
      const files = Array.from(input.files || []);
      const message = files.length > 10 ? 'Maksimal 10 file per unggahan.'
        : files.reduce((total, file) => total + file.size, 0) > 5 * 1024 * 1024
          ? 'Total ukuran file maksimal 5 MB per unggahan.' : '';
      input.setCustomValidity(message);
      if (message) { input.reportValidity(); return; }
      if (!preview) return;
      files.forEach(function (file) {
        const column = document.createElement('div');
        column.className = 'col-12 col-lg-6 mb-3';
        const card = document.createElement('div');
        card.className = 'receipt-file';
        const url = URL.createObjectURL(file);
        urls.push(url);
        if (['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
          const image = document.createElement('img');
          image.className = 'document-image-preview';
          image.src = url;
          image.alt = 'Preview ' + file.name;
          card.append(image);
        } else if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
          const frame = document.createElement('iframe');
          frame.className = 'document-pdf-preview';
          frame.src = url + '#view=FitH';
          frame.title = 'Preview ' + file.name;
          card.append(frame);
        } else {
          const label = document.createElement('div');
          label.className = 'p-4 text-muted';
          label.textContent = 'Dokumen siap dikirim';
          card.append(label);
        }
        const link = document.createElement('a');
        link.className = 'receipt-file-name';
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = file.name + ' — Buka file';
        card.append(link);
        column.append(card);
        preview.append(column);
      });
    });
  });
});
</script>
@endpush
@endonce
