<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerController extends Controller
{
    private function hematQuery(int $userId)
    {
        return OrderItem::with('product')
            ->whereHas('order', fn ($q) => $q->where('user_id', $userId)->where('status', '!=', 'batal'))
            ->where('tipe_harga', 'reseller')->get();
    }

    public static function tier(int $belanja): string
    {
        if ($belanja >= 5000000) {
            return 'Gold';
        }
        if ($belanja >= 1000000) {
            return 'Silver';
        }

        return 'Bronze';
    }

    public function dashboard()
    {
        $user = Auth::user();

        $itemStats = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', function ($join) {
                $join->on('products.id', '=', 'order_items.product_id')
                    ->whereNull('products.deleted_at');
            })
            ->where('orders.user_id', $user->id)
            ->where('orders.status', '!=', 'batal')
            ->selectRaw("
                COALESCE(SUM(order_items.qty), 0) as total_pcs,
                COALESCE(SUM(
                    CASE WHEN order_items.tipe_harga = 'reseller' AND COALESCE(products.harga_enduser, order_items.harga_satuan) > order_items.harga_satuan
                    THEN (COALESCE(products.harga_enduser, order_items.harga_satuan) - order_items.harga_satuan) * order_items.qty
                    ELSE 0 END
                ), 0) as total_hemat
            ")
            ->first();

        $totalHemat = (int) ($itemStats->total_hemat ?? 0);
        $totalPcs = (int) ($itemStats->total_pcs ?? 0);

        $orderStats = Order::query()
            ->where('user_id', $user->id)
            ->selectRaw("
                SUM(CASE WHEN status != 'batal' THEN 1 ELSE 0 END) as total_order,
                COALESCE(SUM(CASE WHEN status IN ('diproses', 'dikirim', 'selesai') THEN total_bayar ELSE 0 END), 0) as belanja,
                SUM(CASE WHEN status = 'menunggu_bayar' THEN 1 ELSE 0 END) as menunggu
            ")
            ->first();

        $totalOrder = (int) ($orderStats->total_order ?? 0);
        $belanja = (int) ($orderStats->belanja ?? 0);
        $menunggu = (int) ($orderStats->menunggu ?? 0);

        $vouchers = Voucher::where('is_active', true)->whereIn('khusus', ['semua', 'reseller'])
            ->where(function ($q) {
                $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', now()->toDateString());
            })
            ->whereColumn('terpakai', '<', 'kuota')->take(5)->get();
        $menipis = Product::where('is_active', true)->where('stok', '>', 0)->where('stok', '<=', 10)->take(5)->get();
        $tier = self::tier($belanja);

        return web_view('reseller-dashboard', compact('user', 'totalHemat', 'totalPcs', 'totalOrder', 'belanja', 'menunggu', 'vouchers', 'menipis', 'tier'));
    }

    public function etalase(Request $r)
    {
        $sort = $r->get('sort', 'margin');
        $products = Product::where('is_active', true)->with('variants')->get()->map(function ($p) {
            $p->margin_rp = max(0, $p->harga_enduser - $p->harga_reseller);
            $p->margin_pct = $p->harga_enduser > 0 ? round($p->margin_rp / $p->harga_enduser * 100) : 0;

            return $p;
        });
        $products = $sort === 'stok' ? $products->sortByDesc('stok')->values() : $products->sortByDesc('margin_rp')->values();

        return web_view('reseller-etalase', compact('products', 'sort'));
    }

    public function hemat()
    {
        $user = Auth::user();
        $orders = Order::with(['items.product', 'voucher'])->where('user_id', $user->id)
            ->where('status', '!=', 'batal')->latest()->get()->map(function ($o) {
                $o->hemat = $o->items->where('tipe_harga', 'reseller')
                    ->sum(fn ($it) => max(0, ($it->product->harga_enduser ?? $it->harga_satuan) - $it->harga_satuan) * $it->qty);

                return $o;
            });
        $totalHemat = $orders->sum('hemat');

        return web_view('reseller-hemat', compact('orders', 'totalHemat'));
    }
}
