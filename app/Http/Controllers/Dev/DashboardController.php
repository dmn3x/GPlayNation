<?php

namespace App\Http\Controllers\Dev;

use App\Enums\GameStatus;
use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\KomisiTransaksi;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Models\Wishlist;
use App\Support\Sql;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $developer = auth()->user()->developer;
        $gameIds = $developer->games()->pluck('id');

        $gross = Transaksi::whereIn('game_id', $gameIds)->where('status', 'success')->sum('total');
        $net = KomisiTransaksi::whereHas('transaksi', fn ($q) => $q->whereIn('game_id', $gameIds))->sum('developer_amount');
        $sales = Transaksi::whereIn('game_id', $gameIds)->where('status', 'success')->count();
        $downloads = Download::whereIn('game_id', $gameIds)->count();
        $recent = Transaksi::whereIn('game_id', $gameIds)->where('status', 'success')->with('game', 'user')->latest()->limit(10)->get();

        // Portable SQL across SQLite, MySQL, and PostgreSQL (group by the full expression rather than select alias).
        $dateExpr = Sql::dateExpression('pembayarans.paid_at', Pembayaran::query()->getConnection());
        $daily = Pembayaran::whereHas('transaksi', fn ($q) => $q->whereIn('game_id', $gameIds))
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw("{$dateExpr} as d, sum(amount) as s")
            ->groupByRaw($dateExpr)
            ->pluck('s', 'd');
        $series = collect(range(1, now()->daysInMonth))
            ->map(fn ($day) => ['label' => (string) $day, 'value' => (float) ($daily[now()->format('Y-m-').str_pad((string) $day, 2, '0', STR_PAD_LEFT)] ?? 0)])
            ->all();

        $wishlistAdds = Wishlist::whereIn('game_id', $gameIds)->count();
        $publishedGames = $developer->games()->where('status', GameStatus::Published)->latest()->limit(5)->get();
        $publishedCount = $developer->games()->where('status', GameStatus::Published)->count();

        return view('developer.dashboard', compact('gross', 'net', 'sales', 'downloads', 'recent', 'series', 'wishlistAdds', 'publishedGames', 'publishedCount'));
    }
}
