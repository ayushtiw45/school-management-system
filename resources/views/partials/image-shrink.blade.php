{{-- Phone camera photos are often 3-8 MB. Before upload, shrink any large photo
     picked in an image/PDF file box to at most 1600 px (logos and signatures to 800 px).
     PDFs and small images are sent as they are. Falls back silently on old browsers. --}}
<script>
(function () {
    if (!window.DataTransfer || !window.createImageBitmap && !window.FileReader) return;
    const LIMIT = 900 * 1024;
    function load(file) {
        return new Promise((ok, no) => { const img = new Image(); const url = URL.createObjectURL(file);
            img.onload = () => { URL.revokeObjectURL(url); ok(img); }; img.onerror = () => { URL.revokeObjectURL(url); no(); }; img.src = url; });
    }
    async function shrink(file, maxSide) {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size <= LIMIT) return file;
        const img = await load(file);
        const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
        const c = document.createElement('canvas');
        c.width = Math.round(img.naturalWidth * scale); c.height = Math.round(img.naturalHeight * scale);
        const keepAlpha = file.type === 'image/png';
        const ctx = c.getContext('2d');
        if (!keepAlpha) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); }
        ctx.drawImage(img, 0, 0, c.width, c.height);
        const type = keepAlpha ? 'image/png' : 'image/jpeg';
        const blob = await new Promise(r => c.toBlob(r, type, 0.82));
        if (!blob || blob.size >= file.size) return file;
        const name = keepAlpha ? file.name : file.name.replace(/\.[^.]+$/, '') + '.jpg';
        return new File([blob], name, { type, lastModified: Date.now() });
    }
    document.addEventListener('change', async function (e) {
        const input = e.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files.length || input.dataset.shrunk === '1') return;
        if (!/image/.test(input.accept || '')) return;
        const big = [...input.files].some(f => /^image\//.test(f.type) && f.size > LIMIT);
        if (!big) return;
        const form = input.form; const btns = form ? form.querySelectorAll('button:not([type=button]), [type=submit]') : [];
        btns.forEach(b => { b.dataset.wasDisabled = b.disabled ? '1' : ''; b.disabled = true; });
        let note = input.parentElement.querySelector('.shrink-note');
        if (!note) { note = document.createElement('div'); note.className = 'shrink-note form-text'; input.insertAdjacentElement('afterend', note); }
        note.textContent = 'Making the photo smaller for a quick upload…';
        try {
            const max = input.name === 'image' ? 800 : 1600;
            const dt = new DataTransfer();
            for (const f of input.files) dt.items.add(await shrink(f, max).catch(() => f));
            input.dataset.shrunk = '1'; input.files = dt.files; delete input.dataset.shrunk;
            const total = [...input.files].reduce((s, f) => s + f.size, 0);
            note.textContent = 'Ready to upload (' + (total / 1024 / 1024).toFixed(1) + ' MB).';
        } catch (err) { note.textContent = ''; }
        btns.forEach(b => { b.disabled = b.dataset.wasDisabled === '1'; });
    }, true);
})();
</script>
