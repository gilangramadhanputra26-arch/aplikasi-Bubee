@php
    $inappUid = auth()->id();
    $inappUnread = $inappUid ? \App\Models\AppNotification::where('user_id', $inappUid)->whereNull('read_at')->count() : 0;
    $inappList = $inappUid
        ? \App\Models\AppNotification::where('user_id', $inappUid)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')
            ->take(10)
            ->get()
        : collect();
    $inappMaxUnread = (int) ($inappUid ? (\App\Models\AppNotification::where('user_id', $inappUid)->whereNull('read_at')->max('id') ?? 0) : 0);
    $bellCompact = $compact ?? false;
@endphp

<div class="relative inline-block" id="inapp-notif-root" data-max-id="{{ $inappMaxUnread }}" data-csrf="{{ csrf_token() }}">
    <button type="button" id="inapp-bell-btn" title="Notifikasi Langsung Aplikasi"
            class="inline-flex items-center justify-center relative hover:bg-white/25 transition active:scale-95 cursor-pointer"
            style="background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.25);color:#fff;border-radius:{{ $bellCompact ? '12px' : '10px' }};{{ $bellCompact ? 'width:36px;height:36px;' : 'padding:7px 11px;' }}">
        <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <span id="inapp-bell-badge"
              style="position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;min-width:18px;height:18px;line-height:18px;text-align:center;border-radius:9999px;padding:0 4px;{{ $inappUnread > 0 ? '' : 'display:none;' }}">
            {{ $inappUnread > 99 ? '99+' : $inappUnread }}
        </span>
    </button>

    <div id="inapp-bell-panel" class="hidden fixed sm:absolute right-2 sm:right-0 top-14 sm:top-11 w-[calc(100vw-16px)] sm:w-80 max-w-sm bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 z-[90] overflow-hidden">
        <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="font-extrabold text-xs text-slate-900">Notifikasi Aplikasi</div>
            <div class="flex items-center gap-2">
                <button type="button" id="btn-enable-browser-notif" class="hidden inline-flex items-center gap-1 text-[10px] font-extrabold text-emerald-700 hover:underline cursor-pointer">
                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Aktifkan Pop-up</span>
                </button>
                <form method="POST" action="/notif/baca-semua" class="m-0">
                    @csrf
                    <button type="submit" class="text-[10px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Tandai dibaca</button>
                </form>
            </div>
        </div>

        <div id="inapp-bell-list" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse($inappList as $n)
            <form method="POST" action="/notif/{{ $n->id }}/baca" class="m-0">
                @csrf
                <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 transition cursor-pointer {{ $n->read_at === null ? 'bg-amber-50/60' : 'bg-white' }}">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 w-6 h-6 rounded-lg flex items-center justify-center shrink-0 {{ $n->level === 'bahaya' ? 'bg-rose-100 text-rose-600' : ($n->level === 'waspada' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                            @if($n->tipe === 'tugas_qc')
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>
                            @elseif($n->level === 'bahaya' || $n->level === 'waspada')
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            @else
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-extrabold text-slate-900 leading-snug">{{ $n->judul }}</div>
                            <div class="text-[11px] text-slate-600 mt-0.5 leading-snug">{{ $n->pesan }}</div>
                            <div class="text-[10px] text-slate-400 mt-1">{{ $n->created_at->format('d M Y, H:i') }} WIB</div>
                        </div>
                    </div>
                </button>
            </form>
            @empty
            <div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- TOAST MELAYANG REAL-TIME --}}
<div id="inapp-live-toast" class="hidden fixed bottom-20 sm:bottom-5 right-4 z-[95] max-w-sm w-[calc(100vw-32px)] bg-slate-900 text-white rounded-2xl shadow-2xl border border-white/15 p-3.5">
    <div class="flex items-start gap-2.5">
        <span class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </span>
        <div class="flex-1 min-w-0">
            <div id="inapp-toast-title" class="font-extrabold text-xs leading-snug"></div>
            <div id="inapp-toast-body" class="text-[11px] text-slate-300 mt-0.5 leading-snug"></div>
            <div class="mt-2 flex items-center gap-2">
                <a id="inapp-toast-link" href="#" class="px-3 py-1 rounded-lg bg-emerald-500 text-slate-950 font-extrabold text-[11px]" style="text-decoration:none">Buka Sekarang →</a>
                <button type="button" id="inapp-toast-close" class="text-[11px] text-slate-400 hover:text-white cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__bubeeInAppNotifInit) return;
    window.__bubeeInAppNotifInit = true;

    const root = document.getElementById('inapp-notif-root');
    if (!root) return;
    const btn = document.getElementById('inapp-bell-btn');
    const panel = document.getElementById('inapp-bell-panel');
    const badge = document.getElementById('inapp-bell-badge');
    const listEl = document.getElementById('inapp-bell-list');
    const enableBtn = document.getElementById('btn-enable-browser-notif');
    const toast = document.getElementById('inapp-live-toast');
    const csrf = root.dataset.csrf || '';
    let lastMaxId = parseInt(root.dataset.maxId || '0', 10);

    if ('Notification' in window && Notification.permission === 'default' && enableBtn) {
        enableBtn.classList.remove('hidden');
        enableBtn.addEventListener('click', () => {
            Notification.requestPermission().then(p => {
                if (p !== 'default') enableBtn.classList.add('hidden');
            });
        });
    }

    btn?.addEventListener('click', (e) => {
        e.stopPropagation();
        panel?.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
        if (panel && !panel.contains(e.target) && !btn.contains(e.target)) {
            panel.classList.add('hidden');
        }
    });
    document.getElementById('inapp-toast-close')?.addEventListener('click', () => toast?.classList.add('hidden'));

    function playChime() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.type = 'sine';
            o.frequency.setValueAtTime(880, ctx.currentTime);
            o.frequency.setValueAtTime(1174, ctx.currentTime + 0.12);
            g.gain.setValueAtTime(0.08, ctx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            o.connect(g);
            g.connect(ctx.destination);
            o.start();
            o.stop(ctx.currentTime + 0.36);
        } catch (err) {}
    }

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function renderItems(items) {
        if (!listEl) return;
        if (!items || !items.length) {
            listEl.innerHTML = '<div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div>';
            return;
        }
        listEl.innerHTML = items.map(n => {
            const box = n.level === 'bahaya' ? 'bg-rose-100 text-rose-600' : (n.level === 'waspada' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700');
            const ic = n.tipe === 'tugas_qc'
                ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3.5 7.5v9L12 21l8.5-4.5v-9L12 3z"/><path d="M3.5 7.5 12 12l8.5-4.5"/><path d="M12 12v9"/></svg>'
                : (n.level === 'bahaya' || n.level === 'waspada'
                    ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
                    : '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>');
            const bg = n.unread ? 'bg-amber-50/60' : 'bg-white';
            return `<form method="POST" action="/notif/${n.id}/baca" class="m-0">
                <input type="hidden" name="_token" value="${escHtml(csrf)}">
                <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 transition cursor-pointer ${bg}">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 w-6 h-6 rounded-lg flex items-center justify-center shrink-0 ${box}">${ic}</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-extrabold text-slate-900 leading-snug">${escHtml(n.judul)}</div>
                            <div class="text-[11px] text-slate-600 mt-0.5 leading-snug">${escHtml(n.pesan)}</div>
                            <div class="text-[10px] text-slate-400 mt-1">${escHtml(n.waktu)}</div>
                        </div>
                    </div>
                </button>
            </form>`;
        }).join('');
    }

    async function pollNotif() {
        try {
            const res = await fetch('/notif/poll', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            if (badge) {
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count > 99 ? '99+' : String(data.unread_count);
                    badge.style.display = '';
                } else {
                    badge.style.display = 'none';
                }
            }
            renderItems(data.items);

            if (data.max_unread_id > lastMaxId) {
                lastMaxId = data.max_unread_id;
                const newest = (data.items || []).find(i => i.unread);
                if (newest) {
                    playChime();
                    if (toast) {
                        document.getElementById('inapp-toast-title').textContent = newest.judul;
                        document.getElementById('inapp-toast-body').textContent = newest.pesan;
                        const lnk = document.getElementById('inapp-toast-link');
                        if (lnk) lnk.href = newest.tautan || '#';
                        toast.classList.remove('hidden');
                        setTimeout(() => toast.classList.add('hidden'), 12000);
                    }
                    if ('Notification' in window && Notification.permission === 'granted') {
                        const bn = new Notification(newest.judul, { body: newest.pesan, icon: '/images/logo-bubee.png' });
                        bn.onclick = () => { window.focus(); if (newest.tautan) window.location.href = newest.tautan; };
                    }
                }
            }
        } catch (e) {}
    }

    setInterval(pollNotif, 20000);
})();
</script>
