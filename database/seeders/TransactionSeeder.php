<?php

namespace Database\Seeders;

use App\Enums\LibrarySource;
use App\Enums\PaymentMethod;
use App\Enums\TransaksiStatus;
use App\Models\Download;
use App\Models\Game;
use App\Models\Komisi;
use App\Models\KomisiTransaksi;
use App\Models\Library;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CommissionService;
use App\Support\Money;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@gplaynation.test')->firstOrFail();

        $komisi = Komisi::whereDate('effective_from', '2026-01-01')->first();
        if ($komisi) {
            $komisi->update(['admin_id' => $admin->id, 'percentage' => '20.00']);
        } else {
            $komisi = Komisi::create([
                'effective_from' => '2026-01-01',
                'admin_id' => $admin->id,
                'percentage' => '20.00',
            ]);
        }

        $service = new CommissionService;
        $buyers = User::whereIn('email', ['user@gplaynation.test', 'user2@gplaynation.test', 'user3@gplaynation.test'])->get();
        $paidGames = Game::published()->where('price', '>', 0)->get();
        $methods = PaymentMethod::cases();

        // 40–70 settled transactions spread over the last 90 days (idempotent via deterministic order_id).
        $count = 55;
        for ($i = 0; $i < $count; $i++) {
            $orderId = 'GPN-20260101-SD'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            if (Transaksi::where('order_id', $orderId)->exists()) {
                continue;
            }

            $game = $paidGames[$i % $paidGames->count()];
            $buyer = $buyers[$i % $buyers->count()];
            $at = now()->subDays($i % 90)->subHours($i % 24)->subMinutes($i % 60);

            $trx = Transaksi::create([
                'order_id' => $orderId,
                'user_id' => $buyer->id,
                'game_id' => $game->id,
                'iap_id' => null,
                'type' => 'game',
                'total' => $game->price,
                'status' => TransaksiStatus::Success,
                'created_at' => $at,
                'updated_at' => $at,
            ]);

            Pembayaran::create([
                'transaksi_id' => $trx->id,
                'method' => $methods[$i % count($methods)],
                'amount' => $trx->total,
                'reference_no' => 'REF-SEED-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'payload' => ['seeded' => true],
                'paid_at' => $at,
                'created_at' => $at,
                'updated_at' => $at,
            ]);

            // Period-honest komisi snapshot: rate in effect at the trx's own date.
            $percentage = $service->percentageFor($trx->created_at);
            $amount = Money::percent($trx->total, $percentage);
            KomisiTransaksi::create([
                'transaksi_id' => $trx->id,
                'komisi_id' => $komisi->id,
                'percentage' => $percentage,
                'amount' => $amount,
                'developer_amount' => Money::sub($trx->total, $amount),
            ]);

            Library::firstOrCreate(
                ['user_id' => $buyer->id, 'game_id' => $game->id],
                ['transaksi_id' => $trx->id, 'source' => LibrarySource::Purchase, 'is_showcased' => ($i % 3) === 0],
            );
        }

        // A few non-settled rows for realism (idempotent via deterministic order_id).
        foreach ([TransaksiStatus::Pending, TransaksiStatus::Failed, TransaksiStatus::Expired] as $s => $status) {
            for ($k = 0; $k < 2; $k++) {
                $orderId = 'GPN-20260101-SN'.str_pad((string) ($s + 1), 2, '0', STR_PAD_LEFT).str_pad((string) ($k + 1), 2, '0', STR_PAD_LEFT);
                if (Transaksi::where('order_id', $orderId)->exists()) {
                    continue;
                }

                $game = $paidGames[($s + $k) % $paidGames->count()];
                $buyer = $buyers[($s + $k) % $buyers->count()];
                $at = now()->subDays($k + 1);

                $trx = Transaksi::create([
                    'order_id' => $orderId,
                    'user_id' => $buyer->id,
                    'game_id' => $game->id,
                    'iap_id' => null,
                    'type' => 'game',
                    'total' => $game->price,
                    'status' => $status,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);

                if ($status === TransaksiStatus::Pending) {
                    Pembayaran::create([
                        'transaksi_id' => $trx->id,
                        'method' => $methods[($s + $k) % count($methods)],
                        'amount' => $trx->total,
                        'reference_no' => 'REF-SEED-'.strtoupper($status->value).'-'.($k + 1),
                        'payload' => ['seeded' => true],
                        'paid_at' => null,
                    ]);
                }
            }
        }

        // A handful of downloads for realism (seed once if none exist).
        if (! Download::exists()) {
            $games = Game::published()->get();
            for ($i = 0; $i < 20; $i++) {
                Download::create([
                    'user_id' => $buyers[$i % $buyers->count()]->id,
                    'game_id' => $games[$i % $games->count()]->id,
                ]);
            }
        }
    }
}
