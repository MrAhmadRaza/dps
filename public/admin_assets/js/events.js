/* Events form: preview chosen photos and shrink big ones in the browser
   before upload, so phone photos of 5-10 MB upload quickly and stay under
   the server's upload limit. The server compresses every photo again. */
(function () {
    'use strict';
    var input = document.querySelector('[data-event-photos]');
    if (!input) return;
    var form = input.form;
    var status = form.querySelector('[data-event-photos-status]');
    var preview = form.querySelector('[data-event-photos-preview]');
    var submit = form.querySelector('[data-event-submit]');
    var MAX_EDGE = 2000, SHRINK_OVER = 1.5 * 1024 * 1024, busy = false;

    function mb(n) { return (n / 1048576).toFixed(1) + ' MB'; }

    function shrink(file) {
        return new Promise(function (resolve) {
            if (file.size <= SHRINK_OVER || !/^image\/(jpeg|png|webp)$/.test(file.type)) return resolve(file);
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                var scale = Math.min(1, MAX_EDGE / Math.max(img.naturalWidth, img.naturalHeight));
                var c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * scale);
                c.height = Math.round(img.naturalHeight * scale);
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url);
                c.toBlob(function (b) {
                    if (!b || b.size >= file.size) return resolve(file);
                    resolve(new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', 0.85);
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    function show(files) {
        preview.innerHTML = '';
        files.forEach(function (f) {
            var d = document.createElement('div'); d.className = 'ev-photo';
            var i = document.createElement('img'); i.className = 'ev-photo-img'; i.alt = ''; i.src = URL.createObjectURL(f);
            var s = document.createElement('small'); s.className = 'text-muted text-truncate'; s.textContent = f.name + ' · ' + mb(f.size);
            d.appendChild(i); d.appendChild(s); preview.appendChild(d);
        });
    }

    input.addEventListener('change', function () {
        var files = Array.prototype.slice.call(input.files || []);
        if (!files.length) { preview.innerHTML = ''; status.textContent = 'You can select several photos at once.'; return; }
        var before = files.reduce(function (t, f) { return t + f.size; }, 0);
        busy = true; if (submit) submit.disabled = true;
        status.textContent = 'Preparing ' + files.length + ' photo(s)…';
        Promise.all(files.map(shrink)).then(function (out) {
            if (typeof DataTransfer !== 'undefined') {
                try {
                    var dt = new DataTransfer();
                    out.forEach(function (f) { dt.items.add(f); });
                    input.files = dt.files;
                } catch (e) { out = files; }
            } else { out = files; }
            var after = out.reduce(function (t, f) { return t + f.size; }, 0);
            status.textContent = out.length + ' photo(s) ready to upload (' + mb(after) + (after < before ? ', reduced from ' + mb(before) : '') + ').';
            show(out);
        }).finally(function () { busy = false; if (submit) submit.disabled = false; });
    });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }
        if (submit) { submit.disabled = true; submit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>Saving…'; }
    });
})();
