<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppNotificationController extends Controller
{
    public function poll()
    {
        $uid = Auth::id();
        $unreadCount = AppNotification::where('user_id', $uid)
            ->whereNull('read_at')
            ->count();

        $items = AppNotification::where('user_id', $uid)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')
            ->take(12)
            ->get()
            ->map(fn (AppNotification $n) => [
                'id' => $n->id,
                'tipe' => $n->tipe,
                'judul' => $n->judul,
                'pesan' => $n->pesan,
                'tautan' => $n->tautan,
                'level' => $n->level,
                'unread' => $n->read_at === null,
                'waktu' => $n->created_at->format('d M Y, H:i').' WIB',
                'relatif' => $n->created_at->diffForHumans(),
            ])
            ->values();

        $maxUnreadId = (int) (AppNotification::where('user_id', $uid)->whereNull('read_at')->max('id') ?? 0);

        return response()->json([
            'unread_count' => $unreadCount,
            'max_unread_id' => $maxUnreadId,
            'items' => $items,
        ]);
    }

    public function baca(Request $r, AppNotification $notif)
    {
        abort_unless((int) $notif->user_id === (int) Auth::id(), 403);

        if ($notif->read_at === null) {
            $notif->update(['read_at' => now()]);
        }

        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        $fallback = Auth::user()->role === 'gudang' ? '/gudang' : '/admin';

        return redirect($notif->tautan ?: $fallback);
    }

    public function bacaSemua(Request $r)
    {
        AppNotification::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('ok', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
