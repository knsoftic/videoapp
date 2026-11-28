/* Scrollix - feed, likes, follows, comments, share, upload, install-as-app (no build step) */
(() => {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const body = document.body;
    const isAuthed = body.dataset.auth === '1';
    const loginUrl = body.dataset.loginUrl || '/login';
    const store = {
        get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* blocked */ } },
    };
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    if (standalone || navigator.userAgent.includes('ScrollixApp')) body.classList.add('in-app');

    /* ---------- helpers ---------- */
    const toastEl = $('#toast');
    let toastTimer;
    function toast(message) {
        if (!toastEl || !message) return;
        toastEl.textContent = message;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3000);
    }
    if (toastEl && toastEl.dataset.message) setTimeout(() => toast(toastEl.dataset.message), 250);

    function fmt(n) {
        n = Number(n) || 0;
        if (n < 1000) return String(n);
        for (const [size, suffix] of [[1e9, 'B'], [1e6, 'M'], [1e3, 'K']]) {
            if (n >= size) {
                const v = n / size;
                return (v < 10 ? v.toFixed(1) : v.toFixed(0)).replace(/\.0$/, '') + suffix;
            }
        }
        return String(n);
    }

    function requireLogin() {
        if (!isAuthed) { window.location.href = loginUrl; return false; }
        return true;
    }

    async function api(url, method = 'POST', payload = null) {
        const opts = {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': ($('meta[name="csrf-token"]') || {}).content || '',
            },
        };
        if (payload) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(payload); }
        const res = await fetch(url, opts);
        if (res.status === 401) { window.location.href = loginUrl; throw new Error('login'); }
        if (res.status === 419) { toast('Session expired. Please refresh the page.'); throw new Error('csrf'); }
        let data = {};
        try { data = await res.json(); } catch (e) { /* empty */ }
        if (!res.ok) {
            const first = data.errors ? Object.values(data.errors)[0][0] : null;
            toast(first || data.message || 'Something went wrong. Try again.');
            throw new Error(String(res.status));
        }
        return data;
    }

    /* ---------- small UI bits ---------- */
    $$('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $('.i-eye', btn).toggleAttribute('hidden', show);
            $('.i-eye-off', btn).toggleAttribute('hidden', !show);
        });
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) e.preventDefault();
    });

    // Edit profile: preview the chosen photo
    const avatarInput = $('#avatar');
    if (avatarInput) {
        avatarInput.addEventListener('change', () => {
            const file = avatarInput.files[0];
            const preview = $('#avatar-preview');
            if (!file || !preview) return;
            const img = document.createElement('img');
            img.className = preview.className;
            img.id = 'avatar-preview';
            img.alt = '';
            img.src = URL.createObjectURL(file);
            preview.replaceWith(img);
        });
    }

    /* ---------- bottom sheets ---------- */
    const backdrop = $('#sheet-backdrop');
    let openSheetEl = null;
    function openSheet(el) {
        closeSheet();
        el.classList.add('open');
        if (backdrop) backdrop.classList.add('open');
        openSheetEl = el;
    }
    function closeSheet() {
        if (openSheetEl) openSheetEl.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
        openSheetEl = null;
    }
    if (backdrop) backdrop.addEventListener('click', closeSheet);
    $$('[data-close-sheet]').forEach((b) => b.addEventListener('click', closeSheet));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSheet(); });

    /* ---------- share ---------- */
    let shareCtx = null;
    async function copyLink(url) {
        try { await navigator.clipboard.writeText(url); toast('Link copied'); } catch (e) { window.prompt('Copy this link', url); }
    }
    async function nativeShare(ctx) {
        if (window.AndroidApp && window.AndroidApp.share) { window.AndroidApp.share(ctx.title || '', ctx.url); return; }
        if (navigator.share) { try { await navigator.share({ title: ctx.title, url: ctx.url }); } catch (e) { /* cancelled */ } return; }
        copyLink(ctx.url);
    }
    function openShare(ctx) {
        const sheet = $('#share-sheet');
        if (!sheet) { nativeShare(ctx); return; }
        shareCtx = ctx;
        sheet.classList.toggle('no-video', !ctx.videoId);
        const soundBtn = $('[data-share="sound"]', sheet);
        if (soundBtn) soundBtn.hidden = !ctx.soundUrl;
        $$('[data-send-to].sent', sheet).forEach((b) => b.classList.remove('sent'));
        openSheet(sheet);
    }
    const shareSheet = $('#share-sheet');
    if (shareSheet) {
        shareSheet.addEventListener('click', async (e) => {
            const to = e.target.closest('[data-send-to]');
            if (to && shareCtx && shareCtx.videoId) {
                if (!requireLogin()) return;
                try {
                    await api(to.dataset.sendTo, 'POST', { video_id: Number(shareCtx.videoId) });
                    to.classList.add('sent');
                    toast('Sent');
                } catch (err) { /* toast shown */ }
                return;
            }
            const b = e.target.closest('[data-share]');
            if (!b || !shareCtx) return;
            if (['duet', 'stitch', 'sound'].includes(b.dataset.share)) {
                if (!requireLogin()) return;
                window.location.href = shareCtx[b.dataset.share + 'Url'];
                return;
            }
            const u = encodeURIComponent(shareCtx.url);
            const t = encodeURIComponent(shareCtx.title || '');
            const targets = {
                whatsapp: `https://wa.me/?text=${t}%20${u}`,
                facebook: `https://www.facebook.com/sharer/sharer.php?u=${u}`,
                x: `https://twitter.com/intent/tweet?url=${u}&text=${t}`,
                telegram: `https://t.me/share/url?url=${u}&text=${t}`,
            };
            const kind = b.dataset.share;
            if (kind === 'copy') await copyLink(shareCtx.url);
            else if (kind === 'more') await nativeShare(shareCtx);
            else if (kind === 'email') window.location.href = `mailto:?subject=${t}&body=${u}`;
            else window.open(targets[kind], '_blank', 'noopener');
            if (shareCtx.countUrl) api(shareCtx.countUrl).then((d) => shareCtx && shareCtx.onCount && shareCtx.onCount(d.count)).catch(() => {});
            closeSheet();
        });
    }
    $$('[data-share-link]').forEach((b) => b.addEventListener('click', () => openShare({ url: b.dataset.shareLink, title: b.dataset.shareTitle || document.title })));

    /* ---------- follow (feed badge, profile button, user rows, inbox) ---------- */
    function setFollowUI(userId, following) {
        $$(`[data-user="${userId}"]`).forEach((el) => {
            el.classList.toggle('is-on', following);
            if (el.classList.contains('follow-badge')) {
                el.classList.remove('settled');
                if (following) setTimeout(() => el.classList.add('settled'), 900);
            }
        });
    }
    async function toggleFollow(el) {
        if (!requireLogin()) return;
        const was = el.classList.contains('is-on');
        setFollowUI(el.dataset.user, !was);
        try {
            const d = await api(el.dataset.url);
            setFollowUI(el.dataset.user, d.following);
            const fc = $('[data-followers-count]');
            if (fc && el.dataset.action === 'follow-btn') fc.textContent = fmt(d.followers);
            if (d.following) toast('Following');
        } catch (e) {
            setFollowUI(el.dataset.user, was);
        }
    }
    $$('.follow-badge.is-on').forEach((b) => b.classList.add('settled'));
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action="follow"], [data-action="follow-btn"]');
        if (el) { e.preventDefault(); toggleFollow(el); }
    });

    /* =====================================================
       Feed
       ===================================================== */
    function initFeed() {
        const feed = $('#feed');
        if (!feed || !$('.reel', feed)) return;

        const hint = $('#sound-hint');
        let muted = store.get('scrollix-muted') !== '0';
        let current = null;
        let loading = false;

        const countEl = (reel, key) => $(`[data-count="${key}"]`, reel);
        function setCount(reel, key, n) {
            const el = countEl(reel, key);
            if (!el) return;
            el.dataset.n = n;
            el.textContent = fmt(n);
        }
        const getCount = (reel, key) => Number((countEl(reel, key) || {}).dataset?.n || 0);

        function applyMute() {
            $$('.reel-video', feed).forEach((v) => { v.muted = muted; });
            $$('[data-action="mute"]').forEach((b) => b.classList.toggle('is-muted', muted));
            if (hint) hint.hidden = !muted;
        }

        function play(reel) {
            const video = $('.reel-video', reel);
            video.muted = muted;
            const p = video.play();
            if (p && p.catch) {
                p.catch(() => {
                    if (!video.muted) {
                        muted = true; // browser blocks sound before the first tap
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
            if (video.paused) { reel.classList.remove('paused'); play(reel); } else { video.pause(); reel.classList.add('paused'); }
        }

        function go(step) {
            const reels = $$('.reel', feed);
            const target = reels[Math.max(0, reels.indexOf(current)) + step];
            if (target) feed.scrollTo({ top: target.offsetTop, behavior: 'smooth' });
        }

        /* like / favorite */
        async function toggleCounter(reel, action, key, url, onMsg, offMsg) {
            if (!requireLogin()) return;
            const btn = $(`[data-action="${action}"]`, reel);
            const was = btn.classList.contains('is-on');
            btn.classList.toggle('is-on', !was);
            btn.classList.remove('pop'); void btn.offsetWidth; if (!was) btn.classList.add('pop');
            setCount(reel, key, Math.max(0, getCount(reel, key) + (was ? -1 : 1)));
            try {
                const d = await api(url);
                const on = action === 'like' ? d.liked : d.saved;
                btn.classList.toggle('is-on', on);
                setCount(reel, key, d.count);
                if (onMsg) toast(on ? onMsg : offMsg);
            } catch (e) {
                btn.classList.toggle('is-on', was);
                setCount(reel, key, Math.max(0, getCount(reel, key) + (was ? 1 : -1)));
            }
        }
        const like = (reel) => toggleCounter(reel, 'like', 'likes', reel.dataset.likeUrl);
        const save = (reel) => toggleCounter(reel, 'save', 'saves', reel.dataset.saveUrl, 'Added to Favorites', 'Removed from Favorites');

        function heartBurst(reel, x, y) {
            const stage = $('.reel-stage', reel);
            const heart = document.createElement('span');
            heart.className = 'heart-burst';
            heart.style.left = x + 'px';
            heart.style.top = y + 'px';
            heart.innerHTML = $('[data-action="like"] .icon', reel).outerHTML;
            stage.appendChild(heart);
            setTimeout(() => heart.remove(), 850);
        }

        /* comments */
        const sheet = $('#comments-sheet');
        const list = $('#comments-list');
        const form = $('#comment-form');
        const setCommentsLabel = (n) => {
            $('#comments-count').textContent = fmt(n);
            const w = $('#comments-word');
            if (w) w.textContent = Number(n) === 1 ? 'comment' : 'comments';
        };
        let commentsReel = null;
        let commentsNext = null;
        let commentsLoading = false;

        async function loadComments(url, append) {
            commentsLoading = true;
            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const d = await res.json();
                if (!append) list.innerHTML = '';
                list.insertAdjacentHTML('beforeend', d.html || '');
                if (!list.children.length) list.innerHTML = '<div class="sheet-empty">No comments yet. Start the conversation!</div>';
                commentsNext = d.next;
                if (!append) setCommentsLabel(d.count);
            } catch (e) {
                if (!append) list.innerHTML = '<div class="sheet-empty">Could not load comments.</div>';
            } finally {
                commentsLoading = false;
            }
        }
        function openComments(reel) {
            if (!sheet) return;
            commentsReel = reel;
            setCommentsLabel(getCount(reel, 'comments'));
            list.innerHTML = '<div class="sheet-loading"><span class="mini-spinner"></span></div>';
            openSheet(sheet);
            loadComments(reel.dataset.commentsUrl, false);
        }
        if (list) {
            list.addEventListener('scroll', () => {
                if (commentsNext && !commentsLoading && list.scrollTop + list.clientHeight > list.scrollHeight - 200) loadComments(commentsNext, true);
            });
            list.addEventListener('click', async (e) => {
                const del = e.target.closest('[data-delete-comment]');
                if (!del || !window.confirm('Delete this comment?')) return;
                try {
                    const d = await api(del.dataset.deleteComment, 'DELETE');
                    del.closest('.comment').remove();
                    setCommentsLabel(d.count);
                    if (commentsReel) setCount(commentsReel, 'comments', d.count);
                    if (!list.children.length) list.innerHTML = '<div class="sheet-empty">No comments yet.</div>';
                } catch (err) { /* toast shown */ }
            });
        }
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const input = form.querySelector('input[name="body"]');
                const text = input.value.trim();
                if (!text || !commentsReel) return;
                input.disabled = true;
                try {
                    const d = await api(commentsReel.dataset.commentPost, 'POST', { body: text });
                    const empty = $('.sheet-empty', list);
                    if (empty) empty.remove();
                    list.insertAdjacentHTML('afterbegin', d.html);
                    list.scrollTop = 0;
                    input.value = '';
                    setCommentsLabel(d.count);
                    setCount(commentsReel, 'comments', d.count);
                } catch (err) { /* toast shown */ } finally {
                    input.disabled = false;
                    input.focus();
                }
            });
        }

        /* infinite scroll */
        async function loadMore() {
            const next = feed.dataset.next;
            if (!next || loading) return;
            loading = true;
            try {
                const res = await fetch(next, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error(res.status);
                const d = await res.json();
                const holder = document.createElement('div');
                holder.innerHTML = d.html;
                $$('.reel', holder).forEach((reel) => { feed.appendChild(reel); setupReel(reel); });
                $$('.follow-badge.is-on', feed).forEach((b) => b.classList.add('settled'));
                feed.dataset.next = d.next || '';
                applyMute();
            } catch (e) { /* retry on next scroll */ } finally {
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

            video.addEventListener('loadedmetadata', () => reel.classList.toggle('is-landscape', video.videoWidth > video.videoHeight));
            video.addEventListener('timeupdate', () => {
                const dur = Number.isFinite(video.duration) ? video.duration : 0;
                if (dur) bar.style.width = (video.currentTime / dur) * 100 + '%';
                // count a view after 2 seconds of watching (once per page)
                if (!reel.dataset.viewed && video.currentTime >= (dur ? Math.min(2, dur * 0.8) : 2)) {
                    reel.dataset.viewed = '1';
                    api(reel.dataset.viewUrl).then((d) => setCount(reel, 'views', d.count)).catch(() => {});
                }
            });
            video.addEventListener('waiting', () => reel.classList.add('buffering'));
            video.addEventListener('playing', () => reel.classList.remove('buffering', 'paused'));
            video.addEventListener('canplay', () => reel.classList.remove('buffering'));

            // single tap = pause/play, double tap = like
            const tap = $('.reel-tap', reel);
            let lastTap = 0;
            let tapTimer = null;
            tap.addEventListener('click', (e) => {
                const now = Date.now();
                if (now - lastTap < 280) {
                    clearTimeout(tapTimer);
                    lastTap = 0;
                    const rect = $('.reel-stage', reel).getBoundingClientRect();
                    heartBurst(reel, e.clientX - rect.left, e.clientY - rect.top);
                    if (!$('[data-action="like"]', reel).classList.contains('is-on')) like(reel);
                    return;
                }
                lastTap = now;
                tapTimer = setTimeout(() => togglePlay(reel), 280);
            });

            // the uploader sees "optimizing" until compression finishes
            if (reel.dataset.statusUrl) {
                const timer = setInterval(async () => {
                    try {
                        const d = await (await fetch(reel.dataset.statusUrl, { headers: { Accept: 'application/json' } })).json();
                        if (d.status !== 'processing') { clearInterval(timer); window.location.reload(); }
                    } catch (e) { /* keep trying */ }
                }, 4000);
            }

            observer.observe(reel);
        }

        // Buttons inside reels
        feed.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const reel = btn.closest('.reel');
            switch (btn.dataset.action) {
                case 'like': like(reel); break;
                case 'save': save(reel); break;
                case 'comments': openComments(reel); break;
                case 'share':
                    openShare({
                        url: reel.dataset.url,
                        title: reel.dataset.title,
                        countUrl: reel.dataset.shareUrl,
                        videoId: reel.dataset.id,
                        duetUrl: reel.dataset.duetUrl,
                        stitchUrl: reel.dataset.stitchUrl,
                        soundUrl: reel.dataset.soundUrl,
                        onCount: (n) => setCount(reel, 'shares', n),
                    });
                    break;
                case 'caption': btn.classList.toggle('expanded'); break;
                default: break;
            }
        });

        // Sound (buttons on every reel + the "Tap to unmute" pill)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action="mute"]');
            if (!btn) return;
            muted = !muted;
            store.set('scrollix-muted', muted ? '1' : '0');
            applyMute();
            if (current) play(current);
        });

        $$('[data-feed-go]').forEach((b) => b.addEventListener('click', () => go(Number(b.dataset.feedGo))));

        document.addEventListener('keydown', (e) => {
            if (openSheetEl || (e.target instanceof Element && e.target.closest('input, textarea, select'))) return;
            if (['ArrowDown', 'PageDown', 'j'].includes(e.key)) { e.preventDefault(); go(1); }
            else if (['ArrowUp', 'PageUp', 'k'].includes(e.key)) { e.preventDefault(); go(-1); }
            else if (e.key === ' ' && current) { e.preventDefault(); togglePlay(current); }
            else if (e.key === 'm' && current) { $('[data-action="mute"]', current).click(); }
            else if (e.key === 'l' && current) { like(current); }
        });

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
       Upload: preview, checks, progress bar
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
            if (!file.type.startsWith('video/')) { input.value = ''; btn.disabled = true; showError('Please choose a video file.'); return; }
            if (file.size > MAX) { input.value = ''; btn.disabled = true; showError('Video must be 100 MB or smaller.'); return; }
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
            if (!input.files || !input.files.length) { showError('Please choose a video.'); return; }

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
                if (xhr.status >= 200 && xhr.status < 300 && data.redirect) { window.location.href = data.redirect; return; }
                reset();
                if (xhr.status === 419) { showError('Your session expired. Refresh the page and try again.'); return; }
                if (xhr.status === 401) { window.location.href = form.dataset.login || loginUrl; return; }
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

    /* ---------- video grids: preview on hover (desktop) ---------- */
    $$('.tile video').forEach((video) => {
        const tile = video.closest('.tile');
        tile.addEventListener('mouseenter', () => video.play().catch(() => {}));
        tile.addEventListener('mouseleave', () => video.pause());
    });

    /* =====================================================
       Install as app (PWA) - the app is the live website
       ===================================================== */
    if ('serviceWorker' in navigator && body.dataset.sw && window.isSecureContext) {
        window.addEventListener('load', () => navigator.serviceWorker.register(body.dataset.sw).catch(() => {}));
    }
    let installPrompt = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        installPrompt = e;
        $$('[data-install-btn]').forEach((b) => { b.hidden = false; });
    });
    $$('[data-install-btn]').forEach((b) => b.addEventListener('click', async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        const choice = await installPrompt.userChoice;
        installPrompt = null;
        if (choice.outcome === 'accepted') b.hidden = true;
    }));
    window.addEventListener('appinstalled', () => {
        $$('[data-install-btn]').forEach((b) => { b.hidden = true; });
        $$('[data-installed-note]').forEach((n) => { n.hidden = false; });
        toast('App installed! Open it from your home screen.');
    });
    if (body.classList.contains('in-app')) $$('[data-installed-note]').forEach((n) => { n.hidden = false; });

    /* ---------- direct messages (chat page) ---------- */
    function initChat() {
        const chat = $('.chat');
        if (!chat) return;
        const list = $('#chat-body');
        const form = $('#chat-form');
        const seen = $('#chat-seen');
        let last = Number(chat.dataset.last) || 0;
        let pollUrl = chat.dataset.poll;
        let timer = null;
        const down = () => { list.scrollTop = list.scrollHeight; };
        function add(html) {
            const holder = document.createElement('div');
            holder.innerHTML = html;
            Array.from(holder.children).forEach((el) => {
                const id = Number(el.dataset.id);
                if (list.querySelector(`[data-id="${id}"]`)) return;
                list.appendChild(el);
                last = Math.max(last, id);
            });
            const intro = $('.chat-intro', list);
            if (intro) intro.remove();
            down();
        }
        function startPoll() {
            clearInterval(timer);
            timer = setInterval(async () => {
                if (document.hidden || !pollUrl) return;
                try {
                    const res = await fetch(`${pollUrl}?after=${last}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const d = await res.json();
                    if (d.html) add(d.html);
                    last = Math.max(last, d.last || 0);
                    const lastRow = list.querySelector('.bubble-row:last-child');
                    seen.hidden = !(d.seen && lastRow && lastRow.classList.contains('mine'));
                } catch (e) { /* retry */ }
            }, 3000);
        }
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = form.querySelector('input');
            const text = input.value.trim();
            if (!text) return;
            input.value = '';
            try {
                const d = await api(chat.dataset.send, 'POST', { body: text });
                add(d.html);
                seen.hidden = true;
                if (!pollUrl) { pollUrl = d.poll; startPoll(); }
            } catch (err) { input.value = text; }
            input.focus();
        });
        down();
        if (pollUrl) startPoll();
    }

    /* ---------- sound previews (sound page, admin) ---------- */
    const previewAudio = new Audio();
    let previewBtn = null;
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-sound-preview]');
        if (!btn) return;
        if (previewBtn === btn && !previewAudio.paused) { previewAudio.pause(); btn.classList.remove('is-playing'); return; }
        $$('[data-sound-preview].is-playing').forEach((b) => b.classList.remove('is-playing'));
        previewAudio.src = btn.dataset.soundPreview;
        previewAudio.play().catch(() => {});
        previewBtn = btn;
        btn.classList.add('is-playing');
    });
    previewAudio.addEventListener('ended', () => { if (previewBtn) previewBtn.classList.remove('is-playing'); });

    // Shared helpers for editor.js, remix.js and live.js
    window.Scrollix = { $, $$, api, toast, fmt, openSheet, closeSheet, requireLogin, isAuthed };

    initFeed();
    initUpload();
    initChat();
})();
