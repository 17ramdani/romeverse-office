// Romeverse HQ — pembaruan "realtime" sederhana (polling).
const $ = (s, el = document) => el.querySelector(s);

// Chip di kotak perintah: isi awalan.
document.querySelectorAll('[data-prefix]').forEach((b) =>
    b.addEventListener('click', () => {
        const ta = $('#cmd-body');
        if (!ta.value.startsWith(b.dataset.prefix)) ta.value = b.dataset.prefix + ta.value;
        ta.focus();
    }),
);

const getJson = async (url) => {
    const r = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (r.status === 401 || r.redirected) location.reload();
    if (!r.ok) throw new Error(r.status);
    return r.json();
};

// Dashboard: perbarui potongan tiap 4 detik (berhenti saat tab tidak terlihat).
if (window.HQ_LIVE) {
    const dot = $('[data-live-dot]');
    const txt = $('[data-live-text]');
    const tick = async () => {
        if (document.hidden) return;
        if (document.activeElement?.closest('[data-live]')) return; // jangan ganggu saat mengetik/klik di dalamnya
        try {
            const { parts } = await getJson(window.HQ_LIVE);
            for (const [k, html] of Object.entries(parts)) {
                const el = $(`[data-live="${k}"]`);
                if (el && el.innerHTML !== html) el.innerHTML = html;
            }
            dot.style.background = 'var(--success)';
            txt.textContent = 'Realtime terhubung';
        } catch {
            dot.style.background = 'var(--error)';
            txt.textContent = 'Koneksi terputus — mencoba lagi';
        }
    };
    setInterval(tick, 4000);
}

// Detail tugas: log proses + status, auto-scroll ke bawah.
const log = $('[data-task-log]');
if (log) {
    const atBottom = () => log.scrollHeight - log.scrollTop - log.clientHeight < 40;
    log.scrollTop = log.scrollHeight;
    if (log.dataset.running === '1') {
        const timer = setInterval(async () => {
            if (document.hidden) return;
            try {
                const stick = atBottom();
                const d = await getJson(log.dataset.taskLog);
                log.innerHTML = d.log;
                $('[data-task-head]').innerHTML = d.head;
                if (stick) log.scrollTop = log.scrollHeight;
                if (!d.running) {
                    clearInterval(timer);
                    $('[data-log-state]').textContent = 'selesai';
                    setTimeout(() => location.reload(), 1200); // tampilkan file & hasil tes
                }
            } catch {}
        }, 3000);
    }
}

// Papan tugas: muat ulang berkala.
const auto = $('[data-autorefresh]');
if (auto) setInterval(() => !document.hidden && location.reload(), Number(auto.dataset.autorefresh) * 1000);
