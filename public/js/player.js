// The web player: the same session rules as the apps' PlayerViewModel.
// Start a playback session (one screen per account), play its HLS stream, send a heartbeat
// every heartbeat_interval_s (also while paused), and stop the session when leaving.
(() => {
    const root = document.querySelector('[data-player]');
    if (!root) return;
    const $ = (s) => root.querySelector(s);
    const video = $('video');
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const ds = root.dataset;

    let session = null;     // {playback_token, heartbeat_interval_s, ...}
    let hls = null;
    let beatTimer = null;
    let chosenHeight = null; // null = Auto
    let playingHeight = null;

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body),
        credentials: 'same-origin',
    });

    // ---- overlays -------------------------------------------------------------------------
    const overlay = $('[data-overlay]');
    function show(heading, body, primary, secondary) {
        $('[data-starting]').hidden = true;
        $('[data-o-heading]').textContent = heading;
        $('[data-o-body]').textContent = body;
        const [pText, pAct] = primary, [sText, sAct] = secondary;
        const p = $('[data-o-primary]'), s = $('[data-o-secondary]');
        p.textContent = pText; p.onclick = pAct;
        s.textContent = sText; s.onclick = sAct;
        overlay.hidden = false;
        p.focus();
    }
    const exit = () => { location.href = ds.exit; };
    const failed = (message) => show("Can't play", message, ['Try again', retry], ['Back', exit]);

    // ---- session --------------------------------------------------------------------------
    async function start(takeover = false) {
        overlay.hidden = true;
        $('[data-starting]').hidden = false;
        let res;
        try {
            res = await post(ds.start, { video_id: Number(ds.video), takeover });
        } catch {
            return failed("Can't reach Jmedia right now. Check your connection.");
        }
        const body = await res.json().catch(() => ({}));
        if (res.status === 401) return (location.href = '/signin');
        if (!res.ok) {
            if (body.code === 'stream_limit_reached') {
                const n = body.max_streams || 1;
                const where = [...new Set((body.open_streams || []).map((s) => s.device_label || s.device_id).filter(Boolean))];
                return show('Too many screens',
                    `Your plan allows ${n} screen${n === 1 ? '' : 's'} at a time.` + (where.length ? ` Now watching on: ${where.join(', ')}.` : ''),
                    ['Watch here instead', () => start(true)], ['Not now', exit]);
            }
            if (body.code === 'plan_inactive') {
                return show('Subscribe to watch',
                    "Your account doesn't have an active plan. Pay with M-Pesa and start watching right away.",
                    ['See plans', () => (location.href = ds.subscribe)], ['Back', exit]);
            }
            if (body.code === 'video_not_found' || res.status === 404) return failed("This video isn't available.");
            return failed(body.message || "Can't play this video right now.");
        }
        if (!body.hls_url) return failed("This video isn't ready to play yet.");
        session = body;
        play(body);
    }

    function play(s) {
        destroyHls();
        const startAt = Math.max(0, s.resume_position_s || 0);
        if (window.Hls && Hls.isSupported()) {
            hls = new Hls({ startPosition: startAt, capLevelToPlayerSize: true, backBufferLength: 60 });
            hls.on(Hls.Events.MANIFEST_PARSED, () => { buildQualities(); video.play().catch(() => {}); });
            hls.on(Hls.Events.LEVEL_SWITCHED, (_, d) => {
                playingHeight = hls.levels[d.level]?.height || null;
                updateBadge();
            });
            hls.on(Hls.Events.ERROR, (_, d) => {
                if (!d.fatal) return;
                const status = d.response?.code;
                if (status === 410) return endedByServer(null);
                if (status === 401 || status === 403) { failed('Playback was refused. Try again.'); return stopSession(); }
                if (d.type === Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); return; }
                failed(d.type === Hls.ErrorTypes.NETWORK_ERROR ? 'Lost connection to the server.' : "Can't play this video right now.");
                stopSession();
            });
            hls.loadSource(s.hls_url);
            hls.attachMedia(video);
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            // Safari plays HLS itself.
            video.src = s.hls_url;
            video.addEventListener('loadedmetadata', () => { video.currentTime = startAt; video.play().catch(() => {}); }, { once: true });
        } else {
            return failed("This browser can't play the stream. Try Chrome, Edge, Firefox or Safari.");
        }
        $('[data-starting]').hidden = true;
        startHeartbeats(s.heartbeat_interval_s || 15);
    }

    function startHeartbeats(seconds) {
        clearTimeout(beatTimer);
        let interval = Math.max(5, seconds);
        const beat = async () => {
            if (!session) return;
            try {
                const res = await post(ds.heartbeat, { token: session.playback_token, position_s: position(), playing: !video.paused });
                if (res.status === 410 || res.status === 404) {
                    const body = await res.json().catch(() => ({}));
                    return endedByServer(body.detail);
                }
                if (res.status === 401 && (await res.clone().json().catch(() => ({}))).signed_out) return (location.href = '/signin');
                const body = await res.json().catch(() => ({}));
                if (body.next_heartbeat_s) interval = Math.max(5, body.next_heartbeat_s);
            } catch {
                // Missed one; the server allows 90 s before the session goes stale.
            }
            beatTimer = setTimeout(beat, interval * 1000);
        };
        beatTimer = setTimeout(beat, interval * 1000);
    }

    function endedByServer(reason) {
        clearTimeout(beatTimer);
        video.pause();
        session = null; // already over on the server
        const messages = {
            taken_over: 'You started watching on another device, so playback stopped here.',
            replaced: 'This video was started again on this device.',
            ended_by_owner: "Playback was stopped from your account's device list.",
            stale: 'Playback stopped because the connection was lost.',
        };
        show('Playback stopped', messages[reason] || 'Playback stopped. It may have moved to another device.',
            ['Watch here', () => start(true)], ['Back', exit]);
    }

    /** Sends the last position so "resume" is exact, then ends the session. Works while the page unloads. */
    function stopSession() {
        clearTimeout(beatTimer);
        if (!session) return;
        const data = new FormData();
        data.append('_token', csrf);
        data.append('token', session.playback_token);
        data.append('position_s', String(position()));
        session = null;
        if (!navigator.sendBeacon || !navigator.sendBeacon(ds.stop, data)) {
            fetch(ds.stop, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(() => {});
        }
    }

    function retry() { stopSession(); start(); }
    function destroyHls() { if (hls) { hls.destroy(); hls = null; } }
    const position = () => Math.max(0, Math.round((video.currentTime || 0) * 10) / 10);

    window.addEventListener('pagehide', stopSession);

    // ---- quality and speed ----------------------------------------------------------------
    const menu = $('[data-menu]');
    const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
    const qualityLabel = (h) => (h >= 2160 ? '4K' : `${h}p`);
    const speedLabel = (v) => (v === 1 ? 'Normal' : `${v}x`);
    let heights = [];

    function buildQualities() {
        heights = [...new Set((hls?.levels || []).map((l) => l.height).filter(Boolean))].sort((a, b) => b - a);
    }
    function updateBadge() {
        const b = $('[data-quality-badge]');
        b.hidden = !playingHeight;
        b.textContent = playingHeight ? qualityLabel(playingHeight) : '';
    }
    function setQuality(h) {
        chosenHeight = h;
        if (!hls) return;
        if (h == null) {
            hls.currentLevel = -1; hls.autoLevelCapping = -1;
        } else {
            // The best rendition at that height.
            let best = -1;
            hls.levels.forEach((l, i) => { if (l.height === h && (best < 0 || l.bitrate > hls.levels[best].bitrate)) best = i; });
            hls.currentLevel = best;
        }
    }
    function option(label, hint, on, act) {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'opt' + (on ? ' on' : '');
        b.innerHTML = '<b></b><span></span>';
        b.firstChild.textContent = label; b.lastChild.textContent = hint || '';
        b.onclick = act;
        return b;
    }
    function heading(text, back) {
        const h = document.createElement('h3');
        if (back) {
            const btn = document.createElement('button');
            btn.type = 'button'; btn.setAttribute('aria-label', 'Back');
            btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>';
            btn.onclick = back; h.append(btn);
        }
        h.append(text);
        return h;
    }
    function openMenu(page = 'main') {
        menu.replaceChildren();
        const playing = playingHeight ? qualityLabel(playingHeight) : null;
        if (page === 'main') {
            menu.append(heading('Settings'));
            const q = chosenHeight == null ? ['Auto', playing].filter(Boolean).join(' · ') : qualityLabel(chosenHeight);
            menu.append(option('Quality', q, false, () => openMenu('quality')));
            menu.append(option('Playback speed', speedLabel(video.playbackRate), false, () => openMenu('speed')));
        } else if (page === 'quality') {
            menu.append(heading('Quality', () => openMenu()));
            menu.append(option('Auto', playing ? `Now ${playing}` : '', chosenHeight == null, () => { setQuality(null); closeMenu(); }));
            heights.forEach((h) => menu.append(option(qualityLabel(h), '', chosenHeight === h, () => { setQuality(h); closeMenu(); })));
        } else {
            menu.append(heading('Playback speed', () => openMenu()));
            speeds.forEach((v) => menu.append(option(speedLabel(v), '', video.playbackRate === v, () => { video.playbackRate = v; closeMenu(); })));
        }
        menu.hidden = false;
        menu.querySelector('.opt')?.focus();
    }
    function closeMenu() { menu.hidden = true; }
    $('[data-settings]').addEventListener('click', (e) => { e.stopPropagation(); menu.hidden ? openMenu() : closeMenu(); });
    document.addEventListener('click', (e) => { if (!menu.hidden && !menu.contains(e.target)) closeMenu(); });

    // ---- chrome: hide the top bar while watching, keyboard shortcuts, next episode ---------
    let idleTimer;
    const wake = () => {
        root.classList.remove('idle');
        clearTimeout(idleTimer);
        idleTimer = setTimeout(() => { if (!video.paused && menu.hidden) root.classList.add('idle'); }, 3000);
    };
    ['mousemove', 'touchstart', 'keydown'].forEach((e) => root.addEventListener(e, wake, { passive: true }));
    video.addEventListener('pause', wake);
    video.addEventListener('play', wake);

    document.addEventListener('keydown', (e) => {
        if (e.target.closest('input, textarea') || !overlay.hidden) return;
        if (e.key === 'Escape' && !menu.hidden) return closeMenu();
        if (e.target === video) return; // the browser's own controls handle keys there
        if (e.key === ' ' || e.key === 'k') { e.preventDefault(); video.paused ? video.play() : video.pause(); }
        else if (e.key === 'ArrowRight' || e.key === 'l') video.currentTime += 10;
        else if (e.key === 'ArrowLeft' || e.key === 'j') video.currentTime = Math.max(0, video.currentTime - 10);
        else if (e.key === 'f') document.fullscreenElement ? document.exitFullscreen() : root.requestFullscreen?.();
        else if (e.key === 'm') video.muted = !video.muted;
    });

    const nextUp = $('[data-next-up]');
    if (nextUp) {
        video.addEventListener('timeupdate', () => {
            nextUp.hidden = !(video.duration && video.duration - video.currentTime < 30);
        });
        video.addEventListener('ended', () => { nextUp.hidden = false; nextUp.focus(); });
    }

    // hls.js loads with `defer`, before this script runs.
    start();
})();
