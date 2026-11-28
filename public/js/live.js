/* LIVE streaming
 *  p2p:     host sends video straight to each viewer with WebRTC; offers/answers go through /live/{id}/signal + poll
 *  livekit: host publishes to LiveKit Cloud, viewers subscribe (needs the livekit-client script)
 * Comments, hearts and viewer counts always go through this app (poll every few seconds). */
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const S = window.Scrollix;
    const host = document.getElementById('live-host');
    const watch = document.getElementById('live-watch');
    const root = host || watch;
    if (!S || !root) return;
    const { $ } = S;

    const video = $('#live-video');
    const commentsEl = $('#live-comments');
    const likesEl = $('#live-likes');
    const viewersEl = $('#live-viewers');
    const heartsEl = $('#live-hearts');
    const heartSvg = $('#live-heart .icon').outerHTML;
    const peerId = host ? 'host' : 'v' + Math.random().toString(36).slice(2, 12);
    let cfg = null;
    let afterSignal = 0;
    let afterComment = 0;
    let pollTimer = null;
    let lastLikes = null;
    let room = null;          // LiveKit room
    let polling = false;
    let handleSignal = async () => {};   // set below for host / viewer

    /* ---------- shared: comments, hearts, polling ---------- */
    function addComment(user, body, sys) {
        const d = document.createElement('div');
        d.className = 'live-comment' + (sys ? ' sys' : '');
        if (user) { const b = document.createElement('b'); b.textContent = user; d.appendChild(b); }
        d.appendChild(document.createTextNode(body));
        commentsEl.appendChild(d);
        while (commentsEl.children.length > 60) commentsEl.firstChild.remove();
        commentsEl.scrollTop = commentsEl.scrollHeight;
    }
    function floatHeart() {
        const h = document.createElement('span');
        h.className = 'float-heart';
        h.style.setProperty('--dx', `${Math.round(Math.random() * 60 - 30)}px`);
        h.innerHTML = heartSvg;
        heartsEl.appendChild(h);
        setTimeout(() => h.remove(), 2300);
    }

    async function poll() {
        if (!cfg || polling) return;
        polling = true;
        try {
            const qs = new URLSearchParams({ peer: peerId, role: host ? 'host' : 'viewer', after_signal: afterSignal, after_comment: afterComment });
            const res = await fetch(`${cfg.poll}?${qs}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const d = await res.json();
            viewersEl.hidden = false;
            viewersEl.querySelector('b').textContent = S.fmt(d.viewers);
            if (lastLikes !== null && d.likes > lastLikes) {
                for (let i = 0; i < Math.min(6, d.likes - lastLikes); i++) setTimeout(floatHeart, i * 140);
            }
            lastLikes = d.likes;
            likesEl.textContent = S.fmt(d.likes);
            (d.comments || []).forEach((c) => { addComment(c.username, c.body); afterComment = Math.max(afterComment, c.id); });
            for (const s of d.signals || []) {
                afterSignal = Math.max(afterSignal, s.id);
                try { await handleSignal(s); } catch (e) { /* ignore one bad signal */ }
            }
            if (!d.on_air && watch) endedView();
        } catch (e) { /* network hiccup - next poll */ } finally {
            polling = false;
        }
    }
    function startPolling(ms) {
        clearInterval(pollTimer);
        poll();
        pollTimer = setInterval(poll, ms);
    }
    function signal(to, type, payload) {
        return fetch(cfg.signal, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ($('meta[name="csrf-token"]') || {}).content || '' },
            body: JSON.stringify({ from: peerId, to, type, payload: payload ? JSON.stringify(payload) : null }),
        }).catch(() => {});
    }

    const form = $('#live-form');
    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = form.querySelector('input');
            const text = input.value.trim();
            if (!text || !cfg) return;
            input.value = '';
            try { await S.api(cfg.comment, 'POST', { body: text }); poll(); } catch (err) { input.value = text; }
        });
    }
    let pendingHearts = 0;
    $('#live-heart').addEventListener('click', () => {
        floatHeart();
        pendingHearts++;
        lastLikes = (lastLikes || 0) + 1;
        likesEl.textContent = S.fmt(lastLikes);
    });
    setInterval(() => {
        if (!pendingHearts || !cfg) return;
        const n = pendingHearts;
        pendingHearts = 0;
        S.api(cfg.like, 'POST', { count: n }).catch(() => {});
    }, 1200);

    /* =====================================================
       HOST
       ===================================================== */
    if (host) {
        const peers = new Map();
        const pending = new Map();
        let stream = null;
        let facing = 'user';
        const statusEl = $('#live-status');
        const msgEl = $('#live-msg');
        const say = (m) => { if (msgEl) { msgEl.textContent = m; msgEl.hidden = !m; } };

        async function startCamera() {
            try {
                const next = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: facing, width: { ideal: 720 }, height: { ideal: 1280 } },
                    audio: { echoCancellation: true, noiseSuppression: true },
                });
                if (stream) stream.getTracks().forEach((t) => t.stop());
                stream = next;
                video.srcObject = stream;
                host.classList.toggle('back-camera', facing === 'environment');
                // swap tracks for viewers already watching
                peers.forEach((pc) => pc.getSenders().forEach((sender) => {
                    const t = stream.getTracks().find((x) => sender.track && x.kind === sender.track.kind);
                    if (t) sender.replaceTrack(t);
                }));
                if (room) {
                    room.localParticipant.trackPublications.forEach((pub) => {
                        const t = pub.track && stream.getTracks().find((x) => x.kind === pub.track.kind);
                        if (t) pub.track.replaceTrack(t);
                    });
                }
                say('');
            } catch (e) {
                say('Camera or microphone is blocked. Allow them in the browser to go LIVE.');
            }
        }

        async function connectViewer(id) {
            if (!stream) return;
            if (peers.has(id)) peers.get(id).close();
            if (peers.size >= 25) return; // free mode: the host's upload speed is the limit
            const pc = new RTCPeerConnection({ iceServers: cfg.ice });
            peers.set(id, pc);
            pending.set(id, []);
            stream.getTracks().forEach((t) => pc.addTrack(t, stream));
            pc.onicecandidate = (e) => { if (e.candidate) signal(id, 'candidate', e.candidate); };
            pc.onconnectionstatechange = () => {
                if (['failed', 'closed'].includes(pc.connectionState)) { pc.close(); peers.delete(id); }
            };
            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);
            signal(id, 'offer', pc.localDescription);
        }

        handleSignal = async (s) => {
            const payload = s.payload ? JSON.parse(s.payload) : null;
            const pc = peers.get(s.from_peer);
            if (s.type === 'join') {
                await connectViewer(s.from_peer);
            } else if (s.type === 'answer' && pc && pc.signalingState === 'have-local-offer') {
                await pc.setRemoteDescription(payload);
                for (const c of pending.get(s.from_peer) || []) await pc.addIceCandidate(c).catch(() => {});
                pending.set(s.from_peer, []);
            } else if (s.type === 'candidate' && pc && payload) {
                if (pc.remoteDescription) await pc.addIceCandidate(payload).catch(() => {});
                else (pending.get(s.from_peer) || []).push(payload);
            } else if (s.type === 'leave' && pc) {
                pc.close();
                peers.delete(s.from_peer);
            }
        };

        async function startLiveKit() {
            const LK = window.LivekitClient;
            if (!LK) { say('LiveKit could not load. Check the internet connection.'); return; }
            room = new LK.Room({ adaptiveStream: true, dynacast: true });
            await room.connect(cfg.livekit.url, cfg.livekit.token);
            for (const t of stream.getTracks()) await room.localParticipant.publishTrack(t);
        }

        async function goLive() {
            const btn = $('#go-live');
            btn.disabled = true;
            try {
                if (!stream) await startCamera();
                if (!stream) { btn.disabled = false; return; }
                cfg = host.dataset.resume
                    ? await (await fetch(host.dataset.resume, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })).json()
                    : await S.api(host.dataset.store, 'POST', { title: $('#live-title').value.trim() });
                host.dataset.resume = '';
                if (cfg.provider === 'livekit') await startLiveKit();
                host.classList.add('is-live');
                $('#live-setup').hidden = true;
                $('#live-pill').hidden = false;
                $('#live-end').hidden = false;
                statusEl.textContent = 'LIVE';
                addComment('', 'You are LIVE! Your followers have been notified.', true);
                startPolling(cfg.provider === 'p2p' ? 1500 : 3000);
            } catch (e) {
                btn.disabled = false;
                say('Could not start the LIVE. Try again.');
            }
        }

        async function endLive() {
            if (!cfg || !window.confirm('End your LIVE?')) return;
            try { await S.api(cfg.end, 'POST'); } catch (e) { /* ended anyway */ }
            clearInterval(pollTimer);
            peers.forEach((pc) => pc.close());
            if (room) room.disconnect();
            if (stream) stream.getTracks().forEach((t) => t.stop());
            window.location.href = $('#live-close').href;
        }

        if ($('#go-live')) {
            $('#go-live').addEventListener('click', goLive);
            $('#cam-switch').addEventListener('click', () => { facing = facing === 'user' ? 'environment' : 'user'; startCamera(); });
            startCamera();
        }
        $('#live-end').addEventListener('click', endLive);
        $('#live-close').addEventListener('click', (e) => {
            if (cfg && host.classList.contains('is-live')) { e.preventDefault(); endLive(); }
        });
        return;
    }

    /* =====================================================
       VIEWER
       ===================================================== */
    cfg = JSON.parse(watch.dataset.cfg);
    const wait = $('#live-wait');
    const unmute = $('#live-unmute');
    let pc = null;
    let pendingCandidates = [];
    let connected = false;
    let ended = false;

    function endedView() {
        if (ended) return;
        ended = true;
        clearInterval(pollTimer);
        if (pc) pc.close();
        if (room) room.disconnect();
        wait.hidden = false;
        wait.innerHTML = '<h2>This LIVE has ended</h2>';
        video.srcObject = null;
    }
    function playVideo() {
        wait.hidden = true;
        video.muted = false;
        video.play().catch(() => {
            video.muted = true;
            video.play().catch(() => {});
            unmute.hidden = false;
        });
    }
    unmute.addEventListener('click', () => {
        video.muted = false;
        video.play().catch(() => {});
        if (room) room.startAudio();
        unmute.hidden = true;
    });

    handleSignal = async (s) => {
        const payload = s.payload ? JSON.parse(s.payload) : null;
        if (s.type === 'offer') {
            if (pc) pc.close();
            pc = new RTCPeerConnection({ iceServers: cfg.ice });
            pc.ontrack = (e) => { video.srcObject = e.streams[0]; playVideo(); };
            pc.onicecandidate = (e) => { if (e.candidate) signal('host', 'candidate', e.candidate); };
            pc.onconnectionstatechange = () => { connected = pc.connectionState === 'connected'; };
            await pc.setRemoteDescription(payload);
            for (const c of pendingCandidates) await pc.addIceCandidate(c).catch(() => {});
            pendingCandidates = [];
            const answer = await pc.createAnswer();
            await pc.setLocalDescription(answer);
            signal('host', 'answer', pc.localDescription);
        } else if (s.type === 'candidate' && payload) {
            if (pc && pc.remoteDescription) await pc.addIceCandidate(payload).catch(() => {});
            else pendingCandidates.push(payload);
        }
    };

    if (watch.dataset.onAir !== '1') return;

    if (cfg.provider === 'livekit') {
        (async () => {
            const LK = window.LivekitClient;
            if (!LK) return;
            try {
                const t = await (await fetch(cfg.token_url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })).json();
                room = new LK.Room({ adaptiveStream: true });
                room.on(LK.RoomEvent.TrackSubscribed, (track) => {
                    if (track.kind === 'video') { track.attach(video); playVideo(); } else if (track.kind === 'audio') { document.body.appendChild(track.attach()); }
                });
                room.on(LK.RoomEvent.AudioPlaybackStatusChanged, () => { unmute.hidden = room.canPlaybackAudio; });
                await room.connect(t.url, t.token);
                unmute.hidden = room.canPlaybackAudio;
            } catch (e) {
                wait.innerHTML = '<p>Could not connect to the LIVE.</p>';
            }
        })();
        startPolling(3000);
    } else {
        startPolling(1500);
        signal('host', 'join');
        setInterval(() => { if (!connected && !ended) signal('host', 'join'); }, 9000);
        window.addEventListener('pagehide', () => signal('host', 'leave'));
    }
});
