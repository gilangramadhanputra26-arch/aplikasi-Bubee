<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id',
        'tipe',
        'judul',
        'pesan',
        'tautan',
        'level',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function kirimKeUser(
        int $userId,
        string $tipe,
        string $judul,
        string $pesan,
        ?string $tautan = null,
        string $level = 'info'
    ): self {
        return static::create([
            'user_id' => $userId,
            'tipe' => $tipe,
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'level' => $level,
        ]);
    }

    public static function kirimKeRole(
        string $role,
        string $tipe,
        string $judul,
        string $pesan,
        ?string $tautan = null,
        string $level = 'info',
        ?int $excludeUserId = null
    ): int {
        $ids = User::where('role', $role)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->pluck('id');

        $count = 0;
        foreach ($ids as $uid) {
            static::kirimKeUser((int) $uid, $tipe, $judul, $pesan, $tautan, $level);
            $count++;
        }

        return $count;
    }
}
