/* Upload page editor: sound, filter, trim, speed, volume, mirror (preview here, ffmpeg applies it on the server) */
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const S = window.Scrollix;
    const form = document.getElementById('upload-form');
    if (!S || !form || !document.getElementById('editor')) return;
    const { $, $$ } = S;

    const preview = $('#preview');
    const editor = $('#editor');
    const audio = $('#sound-audio');
    const soundBtn = $('#preview-sound');
    const ts = $('#trim-start');
    const te = $('#trim-end');
    const field = (id) => $('#f-' + id);
    let duration = 0;
    let start = 0;
    let end = 0;
    let speed = 1;
    let vol = 1;
    let svol = 1;
    let previewSound = false;

    const fmtT = (t) => {
        t = Math.max(0, t || 0);
        return Math.floor(t / 60) + ':' + (t % 60).toFixed(1).padStart(4, '0');
    };
    const hasSound = () => Boolean($('#sound-id').value);

    function applyPreview() {
        const chip = $('.filter-chip.active');
        preview.style.filter = chip && chip.dataset.css !== 'none' ? chip.dataset.css : '';
        preview.style.transform = $('#flip').checked ? 'scaleX(-1)' : '';
        preview.playbackRate = speed;
        preview.muted = !previewSound;
        preview.volume = Math.min(1, vol / 2);
        audio.volume = Math.min(1, svol / 2);
        if (previewSound && hasSound() && !preview.paused) audio.play().catch(() => {});
        else audio.pause();
    }

    function updateTrim(e) {
        let a = Number(ts.value);
        let b = Number(te.value);
        if (b - a < 0.5) {
            if (e && e.target === ts) { a = Math.max(0, b - 0.5); ts.value = a; } else { b = Math.min(Number(te.max), a + 0.5); te.value = b; }
        }
        start = a;
        end = b;
        field('start').value = start > 0.05 ? start.toFixed(2) : 0;
        field('end').value = duration && end < duration - 0.05 ? end.toFixed(2) : 0;
        $('#trim-label').textContent = `${fmtT(start)} - ${fmtT(end)} · ${((end - start) / speed).toFixed(1)}s`;
        if (preview.currentTime < start || preview.currentTime > end) preview.currentTime = start;
    }

    preview.addEventListener('loadedmetadata', () => {
        duration = Number.isFinite(preview.duration) ? preview.duration : 60;
        editor.hidden = false;
        soundBtn.hidden = false;
        ts.max = te.max = duration.toFixed(1);
        ts.value = 0;
        te.value = te.max;
        updateTrim();
        applyPreview();
    });
    preview.addEventListener('timeupdate', () => {
        if (duration && preview.currentTime >= end - 0.05) {
            preview.currentTime = start;
            if (!audio.paused) audio.currentTime = 0;
        }
    });
    preview.addEventListener('play', applyPreview);
    preview.addEventListener('pause', () => audio.pause());
    ts.addEventListener('input', updateTrim);
    te.addEventListener('input', updateTrim);

    $$('.filter-chip').forEach((chip) => chip.addEventListener('click', () => {
        $$('.filter-chip').forEach((c) => c.classList.toggle('active', c === chip));
        field('filter').value = chip.dataset.filter;
        applyPreview();
    }));
    $$('#speed-row [data-speed]').forEach((b) => b.addEventListener('click', () => {
        $$('#speed-row [data-speed]').forEach((x) => x.classList.toggle('active', x === b));
        speed = Number(b.dataset.speed);
        field('speed').value = speed;
        applyPreview();
        updateTrim();
    }));
    $('#vol').addEventListener('input', (e) => {
        vol = Number(e.target.value);
        $('#vol-label').textContent = Math.round(vol * 100) + '%';
        field('volume').value = vol;
        applyPreview();
    });
    $('#svol').addEventListener('input', (e) => {
        svol = Number(e.target.value);
        $('#svol-label').textContent = Math.round(svol * 100) + '%';
        field('svolume').value = svol;
        applyPreview();
    });
    $('#flip').addEventListener('change', (e) => {
        field('flip').value = e.target.checked ? 1 : 0;
        applyPreview();
    });
    soundBtn.addEventListener('click', () => {
        previewSound = !previewSound;
        soundBtn.classList.toggle('on', previewSound);
        if (previewSound) { preview.currentTime = start; audio.currentTime = 0; preview.play().catch(() => {}); }
        applyPreview();
    });

    /* ---------- sound picker ---------- */
    const sheet = $('#sound-sheet');
    const list = $('#sound-list');
    const q = $('#sound-q');
    const listAudio = new Audio();
    let playingItem = null;
    const playSvg = '<svg class="icon i-play" width="20" height="20" viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z" fill="currentColor"/></svg>'
        + '<svg class="icon i-pause" width="20" height="20" viewBox="0 0 24 24"><rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor"/><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor"/></svg>';

    if ($('#sound-id').value) audio.src = $('#sound-id').dataset.url || '';

    function stopList() {
        listAudio.pause();
        if (playingItem) playingItem.classList.remove('playing');
        playingItem = null;
    }
    function render(sounds) {
        list.textContent = '';
        if (!sounds.length) {
            list.innerHTML = '<div class="sheet-empty">No sounds found. Admins can add music in Admin &gt; Sounds.</div>';
            return;
        }
        sounds.forEach((s) => {
            const row = document.createElement('div');
            row.className = 'sound-item';
            const play = document.createElement('button');
            play.type = 'button';
            play.className = 'sound-play';
            play.setAttribute('aria-label', 'Preview');
            play.innerHTML = playSvg;
            const info = document.createElement('div');
            info.className = 'grow';
            const title = document.createElement('strong');
            title.textContent = s.title;
            const meta = document.createElement('small');
            meta.textContent = [s.artist, s.uses ? `${S.fmt(s.uses)} videos` : '', s.featured ? 'Featured' : ''].filter(Boolean).join(' · ') || 'Sound';
            info.append(title, meta);
            const use = document.createElement('button');
            use.type = 'button';
            use.className = 'btn btn-primary btn-xs';
            use.textContent = 'Use';
            row.append(play, info, use);
            play.addEventListener('click', () => {
                if (playingItem === row && !listAudio.paused) { stopList(); return; }
                stopList();
                listAudio.src = s.url;
                listAudio.play().catch(() => {});
                playingItem = row;
                row.classList.add('playing');
            });
            use.addEventListener('click', () => choose(s));
            list.appendChild(row);
        });
    }
    async function load(term) {
        list.innerHTML = '<div class="sheet-loading"><span class="mini-spinner"></span></div>';
        try {
            const res = await fetch(`${form.dataset.sounds}?q=${encodeURIComponent(term)}`, { headers: { Accept: 'application/json' } });
            render((await res.json()).sounds || []);
        } catch (e) {
            list.innerHTML = '<div class="sheet-empty">Could not load sounds.</div>';
        }
    }
    function choose(s) {
        $('#sound-id').value = s.id;
        $('#sound-pick-text').textContent = s.artist ? `${s.title} - ${s.artist}` : s.title;
        $('#sound-clear').hidden = false;
        $('#svol-wrap').hidden = false;
        audio.src = s.url;
        stopList();
        S.closeSheet();
        S.toast('Sound added');
        applyPreview();
    }
    function clearSound() {
        $('#sound-id').value = '';
        $('#sound-pick-text').textContent = 'Add sound';
        $('#sound-clear').hidden = true;
        $('#svol-wrap').hidden = true;
        audio.pause();
        audio.removeAttribute('src');
    }
    $('#sound-pick').addEventListener('click', (e) => {
        if (e.target.closest('#sound-clear')) { clearSound(); return; }
        S.openSheet(sheet);
        load(q.value.trim());
    });
    let searchTimer = null;
    q.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => load(q.value.trim()), 300);
    });
    $$('[data-close-sheet], #sheet-backdrop').forEach((el) => el.addEventListener('click', () => { stopList(); S.closeSheet(); }));
});
