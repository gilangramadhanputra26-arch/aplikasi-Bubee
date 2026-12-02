<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama', 'deskripsi', 'kategori', 'foto', 'berat_gram', 'panjang_cm', 'lebar_cm', 'tinggi_cm', 'stok', 'stok_gudang', 'harga_enduser', 'harga_reseller', 'min_reseller', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function hargaUntuk($user, $variant = null): int
    {
        if ($variant && $variant instanceof ProductVariant) {
            return $variant->hargaUntuk($user);
        }
        if ($user && ($user->role ?? '') === 'reseller' && ($user->status_reseller ?? '') === 'approved') {
            return (int) $this->harga_reseller;
        }

        return (int) $this->harga_enduser;
    }

    public function daftarUkuran(): array
    {
        return $this->variants
            ->pluck('ukuran')
            ->filter(fn ($u) => ! empty($u) && $u !== 'All Size')
            ->unique()
            ->sortBy(function ($u) {
                preg_match('/(\d+)/', $u, $m);
                return isset($m[1]) ? (int) $m[1] : 0;
            })
            ->values()
            ->all();
    }

    public function hargaRentang($user = null): string
    {
        $variantsWithPrice = $this->variants->filter(fn ($v) => ! empty($v->attributes['harga_enduser']));
        if ($variantsWithPrice->isEmpty()) {
            return 'Rp '.number_format($this->hargaUntuk($user));
        }

        $min = $variantsWithPrice->min(fn ($v) => $v->hargaUntuk($user));
        $max = $variantsWithPrice->max(fn ($v) => $v->hargaUntuk($user));

        if ($min === $max) {
            return 'Rp '.number_format($min);
        }

        return 'Rp '.number_format($min).' - Rp '.number_format($max);
    }

    public function statusStok(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }
        if ($this->stok <= 10) {
            return 'menipis';
        }

        return 'tersedia';
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('urutan');
    }

    public function semuaFotoWithMeta(): array
    {
        $list = [];
        $seen = [];

        $extraImages = $this->relationLoaded('images') ? $this->images : $this->images()->orderBy('urutan')->get();

        if ($this->foto) {
            $imgModel = $extraImages->firstWhere('foto', $this->foto);
            $list[] = [
                'foto' => $this->foto,
                'judul' => $imgModel?->judul ?? 'Foto Utama',
            ];
            $seen[] = $this->foto;
        }

        foreach ($extraImages as $img) {
            if ($img->foto && ! in_array($img->foto, $seen)) {
                $list[] = [
                    'foto' => $img->foto,
                    'judul' => $img->judul ?? '',
                ];
                $seen[] = $img->foto;
            }
        }

        return $list;
    }

    public function semuaFoto(): array
    {
        return array_column($this->semuaFotoWithMeta(), 'foto');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function prices()
    {
        return $this->hasMany(ProductPrice::class)->orderBy('level')->orderBy('min_qty');
    }

    public function ratingRata(): float
    {
        return round((float) $this->reviews()->avg('rating'), 1);
    }

    public function syncStok(): void
    {
        $totals = $this->variants()
            ->selectRaw('COALESCE(SUM(stok), 0) as total_katalog, COALESCE(SUM(stok_gudang), 0) as total_gudang')
            ->first();

        $this->update([
            'stok' => (int) ($totals->total_katalog ?? 0),
            'stok_gudang' => (int) ($totals->total_gudang ?? 0),
        ]);
    }
}
