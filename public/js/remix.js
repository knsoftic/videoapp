/* Duet / Stitch recorder: camera + microphone recorded in the browser, combined on the server with ffmpeg */
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const S = window.Scrollix;
    const root = document.getElementById('remix');
    if (!S || !root) return;
    const { $, $$ } = S;

    const type = root.dataset.type;
    const maxSec = Number(root.dataset.max) || 60;
    const orig = $('#orig');
    const cam = $('#cam');
    const take = $('#take');
    const msg = $('#cam-msg');
    const recBtn = $('#rec-btn');
    const dot = $('#rec-dot');
    const timeEl = $('#rec-time');
    const form = $('#remix-form');
    const fileInput = $('#remix-file');
    const errorBox = $('#upload-error');
    let stream = null;
    let recorder = null;
    let chunks = [];
    let recorded = null;
    let timer = null;
    let t0 = 0;
    let stitchStart = 0;
    let stitchLen = 5;

    const showError = (m) => { errorBox.textContent = m; errorBox.hidden = false; };

    async function startCam() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
            msg.querySelector('span').textContent = 'Recording is not supported in this browser. Choose a video instead.';
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 1280 } },
                audio: { echoCancellation: true, noiseSuppression: true },
            });
            cam.srcObject = stream;
            msg.hidden = true;
            recBtn.disabled = false;
        } catch (e) {
            msg.querySelector('span').textContent = 'Camera or microphone is blocked. Allow it in the browser, or choose a video instead.';
        }
    }
    $('#cam-start').addEventListener('click', startCam);
    startCam();

    // Stitch: pick which part of the original to use
    if (type === 'stitch') {
        const range = $('#stitch-start');
        const label = $('#stitch-label');
        const update = () => {
            stitchStart = Number(range.value);
            label.textContent = `${stitchStart.toFixed(1)}s - ${(stitchStart + stitchLen).toFixed(1)}s`;
            $('#f-stitch-start').value = stitchStart;
            $('#f-stitch-len').value = stitchLen;
            orig.currentTime = stitchStart;
        };
        range.addEventListener('input', update);
        $$('#stitch-len [data-len]').forEach((b) => b.addEventListener('click', () => {
            $$('#stitch-len [data-len]').forEach((x) => x.classList.toggle('active', x === b));
            stitchLen = Number(b.dataset.len);
            update();
        }));
        orig.addEventListener('timeupdate', () => {
            if (!recorder && orig.currentTime > stitchStart + stitchLen) { orig.pause(); orig.currentTime = stitchStart; }
        });
        orig.addEventListener('click', () => (orig.paused ? orig.play() : orig.pause()));
        update();
    }

    function pickMime() {
        const types = ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4'];
        return types.find((t) => window.MediaRecorder && MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t)) || '';
    }

    function startRecording() {
        if (!stream) return;
        chunks = [];
        recorded = null;
        const mime = pickMime();
        recorder = new MediaRecorder(stream, mime ? { mimeType: mime, videoBitsPerSecond: 2500000 } : undefined);
        recorder.ondataavailable = (e) => { if (e.data && e.data.size) chunks.push(e.data); };
        recorder.onstop = finished;
        if (type === 'duet') {
            orig.currentTime = 0;
            orig.muted = false;
            orig.play().catch(() => {});
            orig.onended = stopRecording;
        }
        recorder.start(250);
        t0 = Date.now();
        recBtn.classList.add('recording');
        dot.hidden = false;
        timer = setInterval(() => {
            const secs = (Date.now() - t0) / 1000;
            timeEl.textContent = `${Math.floor(secs / 60)}:${String(Math.floor(secs % 60)).padStart(2, '0')}`;
            if (secs >= maxSec) stopRecording();
        }, 250);
    }

    function stopRecording() {
        if (!recorder || recorder.state !== 'recording') return;
        recorder.stop();
        clearInterval(timer);
        orig.pause();
        orig.onended = null;
        recBtn.classList.remove('recording');
        dot.hidden = true;
    }

    function finished() {
        const mime = recorder.mimeType || 'video/webm';
        recorded = new File([new Blob(chunks, { type: mime })], `remix.${mime.includes('mp4') ? 'mp4' : 'webm'}`, { type: mime.split(';')[0] });
        recorder = null;
        showTake(URL.createObjectURL(recorded));
    }

    function showTake(url) {
        cam.hidden = true;
        take.src = url;
        take.hidden = false;
        form.hidden = false;
        recBtn.disabled = true;
        errorBox.hidden = true;
        take.onplay = () => {
            if (type === 'duet') { orig.currentTime = take.currentTime; orig.muted = false; orig.play().catch(() => {}); }
        };
        take.onpause = () => orig.pause();
        take.play().catch(() => {});
    }

    $('#retake').addEventListener('click', () => {
        take.pause();
        take.hidden = true;
        cam.hidden = false;
        form.hidden = true;
        recorded = null;
        fileInput.value = '';
        recBtn.disabled = !stream;
    });

    recBtn.addEventListener('click', () => (recorder && recorder.state === 'recording' ? stopRecording() : startRecording()));

    fileInput.addEventListener('change', () => {
        const f = fileInput.files[0];
        if (!f) return;
        if (!f.type.startsWith('video/')) { showError('Please choose a video file.'); return; }
        recorded = null;
        showTake(URL.createObjectURL(f));
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!S.requireLogin()) return;
        const fd = new FormData(form);
        if (recorded) fd.set('video', recorded);
        if (!fd.get('video') || !fd.get('video').size) { showError('Record or choose a video first.'); return; }

        const btnText = $('#post-text');
        const bar = $('#progress-bar');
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
            form.classList.remove('uploading');
            btnText.textContent = 'Post';
            $('#post-btn').disabled = false;
            const first = data.errors ? Object.values(data.errors)[0][0] : null;
            showError(first || data.message || 'Upload failed. Please try again.');
        });
        xhr.addEventListener('error', () => { form.classList.remove('uploading'); $('#post-btn').disabled = false; showError('Network error. Try again.'); });
        form.classList.add('uploading');
        $('#post-btn').disabled = true;
        if (stream) stream.getTracks().forEach((t) => t.stop());
        xhr.send(fd);
    });
});
