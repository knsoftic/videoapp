/* Scrollix — feed, upload and small UI helpers (no build step needed) */
(() => {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const store = {
        get(key) { try { return localStorage.getItem(key); } catch (e) { return null; } },
        set(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* storage blocked */ } },
    };

    /* ---------- Snackbar ---------- */
    const toastEl = $('#toast');
    let toastTimer;
    function toast(message) {
        if (!toastEl || !message) return;
        toastEl.textContent = message;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3200);
    }
    if (toastEl && toastEl.dataset.message) setTimeout(() => toast(toastEl.dataset.message), 250);

    /* ---------- Show / hide password ---------- */
    $$('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $('.i-eye', btn).toggleAttribute('hidden', show);
            $('.i-eye-off', btn).toggleAttribute('hidden', !show);
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    /* ---------- Confirm before submitting (e.g. delete) ---------- */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) e.preventDefault();
    });

    /* ---------- Share a link ---------- */
    async function share(url) {
        if (navigator.share) {
            try { await navigator.share({ title: document.title, url }); } catch (e) { /* cancelled */ }
            return;
        }
        try {
            await navigator.clipboard.writeText(url);
            toast('Link copied');
        } catch (e) {
            window.prompt('Copy this link', url);
        }
    }

    /* =====================================================
       Feed: snap scrolling, autoplay, mute, infinite load
       ===================================================== */
    function initFeed() {
        const feed = $('#feed');
        if (!feed || !$('.reel', feed)) return;

        const hint = $('#sound-hint');
        let muted = store.get('scrollix-muted') !== '0';
        let current = null;
        let loading = false;

        function applyMute() {
            $$('.reel-video', feed).forEach((v) => { v.muted = muted; });
            $$('[data-action="mute"].act', feed).forEach((b) => b.classList.toggle('is-muted', muted));
            if (hint) hint.hidden = !muted;
        }

        function play(reel) {
            const video = $('.reel-video', reel);
            video.muted = muted;
            const p = video.play();
            if (p && p.catch) {
                p.catch(() => {
                    if (!video.muted) {
                        // Browser blocked sound before the first tap: play muted instead.
                        muted = true;
                        applyMute();
                        video.play().catch(() => reel.classList.add('paused'));
                    } else {
                        reel.classList.add('paused');
                    }
                });
            }
        }

        function togglePlay(reel) {
            const video = $('.reel-video', reel);
            if (video.paused) {
                reel.classList.remove('paused');
                play(reel);
            } else {
                video.pause();
                reel.classList.add('paused');
            }
        }

        function go(step) {
            const reels = $$('.reel', feed);
            const index = Math.max(0, reels.indexOf(current));
            const target = reels[index + step];
            if (target) feed.scrollTo({ top: target.offsetTop, behavior: 'smooth' });
        }

        async function loadMore() {
            const next = feed.dataset.next;
            if (!next || loading) return;
            loading = true;
            try {
                const res = await fetch(next, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                const holder = document.createElement('div');
                holder.innerHTML = data.html;
                $$('.reel', holder).forEach((reel) => { feed.appendChild(reel); setupReel(reel); });
                feed.dataset.next = data.next || '';
                applyMute();
            } catch (e) {
                /* try again on next scroll */
            } finally {
                loading = false;
            }
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const reel = entry.target;
                const video = $('.reel-video', reel);
                if (entry.isIntersecting && entry.intersectionRatio >= 0.6) {
                    if (current && current !== reel) $('.reel-video', current).pause();
                    current = reel;
                    reel.classList.remove('paused');
                    play(reel);

                    const next = reel.nextElementSibling;
                    if (next && next.classList.contains('reel')) $('.reel-video', next).preload = 'auto';

                    const reels = $$('.reel', feed);
                    if (reels.indexOf(reel) >= reels.length - 3) loadMore();
                } else {
                    video.pause();
                }
            });
        }, { root: feed, threshold: [0, 0.6] });

        function setupReel(reel) {
            if (reel.dataset.ready) return;
            reel.dataset.ready = '1';
            const video = $('.reel-video', reel);
            const bar = $('.reel-progress span', reel);
            video.muted = muted;

            video.addEventListener('loadedmetadata', () => {
                reel.classList.toggle('is-landscape', video.videoWidth > video.videoHeight);
            });
            video.addEventListener('timeupdate', () => {
                if (video.duration) bar.style.width = (video.currentTime / video.duration) * 100 + '%';
            });
            video.addEventListener('waiting', () => reel.classList.add('buffering'));
            video.addEventListener('playing', () => reel.classList.remove('buffering', 'paused'));
            video.addEventListener('canplay', () => reel.classList.remove('buffering'));
            $('.reel-tap', reel).addEventListener('click', () => togglePlay(reel));
            observer.observe(reel);
        }

        // Buttons inside the feed (and the "Tap to unmute" pill)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const action = btn.dataset.action;
            if (action === 'mute') {
                muted = !muted;
                store.set('scrollix-muted', muted ? '1' : '0');
                applyMute();
                if (current) play(current);
            } else if (action === 'share') {
                share(btn.dataset.url);
            } else if (action === 'caption') {
                btn.classList.toggle('expanded');
            }
        });

        $$('[data-feed-go]').forEach((b) => b.addEventListener('click', () => go(Number(b.dataset.feedGo))));

        document.addEventListener('keydown', (e) => {
            if (e.target instanceof Element && e.target.closest('input, textarea, select')) return;
            if (['ArrowDown', 'PageDown', 'j'].includes(e.key)) { e.preventDefault(); go(1); }
            else if (['ArrowUp', 'PageUp', 'k'].includes(e.key)) { e.preventDefault(); go(-1); }
            else if (e.key === ' ' && current) { e.preventDefault(); togglePlay(current); }
            else if (e.key === 'm' && current) { $('[data-action="mute"]', current).click(); }
        });

        // Pause when the app/tab goes to the background
        document.addEventListener('visibilitychange', () => {
            if (!current) return;
            const video = $('.reel-video', current);
            if (document.hidden) video.pause();
            else if (!current.classList.contains('paused')) play(current);
        });

        $$('.reel', feed).forEach(setupReel);
        $('.reel-video', feed).preload = 'auto';
        applyMute();
    }

    /* =====================================================
       Upload: preview, validation, progress bar
       ===================================================== */
    function initUpload() {
        const form = $('#upload-form');
        if (!form) return;

        const MAX = 100 * 1024 * 1024;
        const input = $('#video-input');
        const drop = $('#drop');
        const preview = $('#preview');
        const meta = $('#file-meta');
        const btn = $('#post-btn');
        const btnText = $('#post-text');
        const bar = $('#progress-bar');
        const errorBox = $('#upload-error');
        const caption = $('#caption');
        const counter = $('#caption-count');
        let objectUrl = null;

        const formatSize = (b) => (b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB');
        const showError = (msg) => { errorBox.textContent = msg; errorBox.hidden = false; };
        const clearError = () => { errorBox.hidden = true; errorBox.textContent = ''; };

        function reset() {
            form.classList.remove('uploading');
            bar.style.width = '0';
            btnText.textContent = 'Post video';
            btn.disabled = !(input.files && input.files.length);
        }

        function pick(file) {
            clearError();
            if (!file) return;
            if (!file.type.startsWith('video/')) { input.value = ''; btn.disabled = true; return showError('Please choose a video file.'); }
            if (file.size > MAX) { input.value = ''; btn.disabled = true; return showError('Video must be 100 MB or smaller.'); }

            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
            preview.play().catch(() => {});
            drop.classList.add('has-video');

            meta.hidden = false;
            $('#file-name').textContent = file.name;
            $('#file-size').textContent = formatSize(file.size);
            btn.disabled = false;
        }

        input.addEventListener('change', () => pick(input.files[0]));
        $('#change-video').addEventListener('click', () => input.click());

        ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, () => drop.classList.remove('dragover')));
        drop.addEventListener('drop', (e) => {
            e.preventDefault();
            const files = e.dataTransfer && e.dataTransfer.files;
            if (!files || !files.length) return;
            try { input.files = files; } catch (err) { /* old browser */ }
            pick(files[0]);
        });

        const updateCount = () => { counter.textContent = caption.value.length; };
        caption.addEventListener('input', updateCount);
        updateCount();

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            clearError();
            if (!input.files || !input.files.length) return showError('Please choose a video.');

            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.addEventListener('progress', (ev) => {
                if (!ev.lengthComputable) return;
                const pct = Math.round((ev.loaded / ev.total) * 100);
                bar.style.width = pct + '%';
                btnText.textContent = pct < 100 ? `Uploading ${pct}%` : 'Processing...';
            });

            xhr.addEventListener('load', () => {
                let data = {};
                try { data = JSON.parse(xhr.responseText); } catch (err) { /* not JSON */ }
                if (xhr.status >= 200 && xhr.status < 300 && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                reset();
                if (xhr.status === 419) return showError('Your session expired. Refresh the page and try again.');
                if (xhr.status === 401) { window.location.href = form.dataset.login || '/login'; return; }
                const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                showError(firstError || data.message || 'Upload failed. Please try again.');
            });

            xhr.addEventListener('error', () => { reset(); showError('Network error. Please check your connection and try again.'); });

            form.classList.add('uploading');
            btn.disabled = true;
            btnText.textContent = 'Uploading 0%';
            xhr.send(new FormData(form));
        });
    }

    /* ---------- Profile grid: preview on hover (desktop) ---------- */
    function initGrid() {
        $$('.tile').forEach((tile) => {
            const video = $('video', tile);
            tile.addEventListener('mouseenter', () => video.play().catch(() => {}));
            tile.addEventListener('mouseleave', () => video.pause());
        });
    }

    initFeed();
    initUpload();
    initGrid();
})();
