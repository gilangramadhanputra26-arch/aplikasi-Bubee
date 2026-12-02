<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    protected $fillable = [
        'user_id',
        'assigned_to',
        'verified_by',
        'approved_by',
        'no_surat_jalan',
        'supplier',
        'catatan_admin',
        'catatan_acc',
        'foto_surat_jalan',
        'status',
        'blind_count',
        'verified_at',
        'approved_at',
        'status_klaim',
        'catatan_klaim',
        'tindak_lanjut_at',
    ];

    protected $casts = [
        'blind_count' => 'boolean',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'tindak_lanjut_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(PenerimaanItem::class, 'penerimaan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function bisaDicekGudang(): bool
    {
        return in_array($this->status, ['dicatat', 'hitung_ulang'], true);
    }

    public function menungguAcc(): bool
    {
        return $this->status === 'menunggu_acc';
    }

    public function hasilQcAdaSelisih(): bool
    {
        $this->loadMissing('items');

        return $this->items->contains(fn (PenerimaanItem $it) => $it->totalBermasalah() > 0 || (int) $it->qty_lebih > 0);
    }

    public function bolehDiaksesGudang(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role !== 'gudang') {
            return false;
        }

        return $this->assigned_to === null || (int) $this->assigned_to === (int) $user->id;
    }

    public function adaMasalah(): bool
    {
        return in_array($this->status, ['bermasalah', 'ditolak'], true);
    }

    public function klaimAktif(): bool
    {
        return in_array($this->status_klaim, ['menunggu_supplier', 'diklaim'], true);
    }

    public function statusMeta(): array
    {
        return match ($this->status) {
            'diverifikasi' => ['label' => 'DISETUJUI ADMIN (AMAN)', 'bg' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'bermasalah' => ['label' => 'DISETUJUI (ADA SELISIH)', 'bg' => 'bg-amber-100 text-amber-800 border-amber-300'],
            'ditolak' => ['label' => 'DITOLAK (0 LOLOS)', 'bg' => 'bg-rose-100 text-rose-800 border-rose-300'],
            'menunggu_acc' => ['label' => 'MENUNGGU ACC ADMIN', 'bg' => 'bg-amber-100 text-amber-900 border-amber-300'],
            'hitung_ulang' => ['label' => 'PERLU HITUNG ULANG', 'bg' => 'bg-rose-100 text-rose-800 border-rose-300'],
            default => ['label' => 'MENUNGGU CEK GUDANG', 'bg' => 'bg-sky-100 text-sky-800 border-sky-200'],
        };
    }

    public function klaimMeta(): array
    {
        return match ($this->status_klaim) {
            'menunggu_supplier' => ['label' => 'Belum Ditindaklanjuti', 'bg' => 'bg-rose-100 text-rose-800'],
            'diklaim' => ['label' => 'Sudah Dikomplain / Diproses', 'bg' => 'bg-amber-100 text-amber-800'],
            'diganti_barang' => ['label' => 'Selesai — Diganti Barang', 'bg' => 'bg-emerald-100 text-emerald-800'],
            'refund_potong_tagihan' => ['label' => 'Selesai — Refund / Potong Tagihan', 'bg' => 'bg-emerald-100 text-emerald-800'],
            'selesai' => ['label' => 'Tindak Lanjut Selesai', 'bg' => 'bg-slate-200 text-slate-700'],
            default => ['label' => 'Tidak Ada Catatan', 'bg' => 'bg-slate-100 text-slate-500'],
        };
    }

    public function teksTugasWa(): string
    {
        $this->loadMissing('items.product', 'items.variant', 'assignee');
        $baris = [];
        foreach ($this->items as $idx => $it) {
            $nama = ($it->product->nama ?? 'Barang').($it->variant ? ' ('.$it->variant->label().')' : '');
            if ($this->blind_count) {
                $baris[] = ($idx + 1).". {$nama} [Hitung Fisik - Blind Count]";
            } else {
                $baris[] = ($idx + 1).". {$nama} — Klaim: {$it->qty_klaim} pcs";
            }
        }

        return 'Halo '.($this->assignee->name ?? 'Tim Gudang').",\n\n"
            ."Ada tugas *Cek Kedatangan (QC)* baru dari Admin:\n"
            ."No. Surat Jalan: *{$this->no_surat_jalan}*\n"
            .'Supplier: '.($this->supplier ?: '-')."\n"
            .'Dicatat: '.$this->created_at->format('d M Y, H:i')." WIB\n"
            .($this->catatan_admin ? "Instruksi Admin: {$this->catatan_admin}\n" : '')
            ."Daftar barang:\n".implode("\n", $baris)
            ."\n\nSilakan cek fisik di Portal Gudang (/gudang/penerimaan/{$this->id}).";
    }

    public function teksBeritaAcaraWa(): string
    {
        $this->loadMissing('items.product', 'items.variant', 'verifier');
        $baris = [];
        foreach ($this->items as $it) {
            if ($it->totalBermasalah() > 0 || $it->qty_lebih > 0) {
                $detail = [];
                if ($it->qty_rusak > 0) {
                    $detail[] = "Rusak: {$it->qty_rusak}";
                }
                if ($it->qty_kurang > 0) {
                    $detail[] = "Kurang kirim: {$it->qty_kurang}";
                }
                if ($it->qty_salah > 0) {
                    $detail[] = "Salah varian/barang: {$it->qty_salah}";
                }
                if ($it->qty_lebih > 0) {
                    $detail[] = "Kelebihan: +{$it->qty_lebih}";
                }
                $nama = ($it->product->nama ?? 'Barang').($it->variant ? ' ('.$it->variant->label().')' : '');
                $baris[] = "- {$nama} [Klaim {$it->qty_klaim}, Lolos {$it->qty_lolos}] -> ".implode(', ', $detail).($it->catatan ? " | Catatan: {$it->catatan}" : '');
            }
        }

        return 'Halo '.($this->supplier ?: 'Supplier').",\n\n"
            ."Kami dari *Bubee* menyampaikan Berita Acara Ketidaksesuaian QC Gudang:\n"
            ."No. Surat Jalan: *{$this->no_surat_jalan}*\n"
            .'Petugas QC: '.($this->verifier->name ?? 'Tim Gudang')."\n"
            ."Rincian ketidaksesuaian:\n"
            .implode("\n", $baris)
            ."\n\nMohon konfirmasi penggantian barang susulan atau potong tagihan/refund. Terima kasih.";
    }
}
