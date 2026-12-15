<?php

namespace App\Services;

use App\Enums\LibrarySource;
use App\Enums\PaymentMethod;
use App\Enums\TransaksiStatus;
use App\Exceptions\Payment\AmountMismatchException;
use App\Exceptions\Payment\InvalidSignatureException;
use App\Exceptions\Payment\PaymentNotConfiguredException;
use App\Models\IapOwnership;
use App\Models\Library;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Services\Payment\Signature;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

class SettlementService
{
    public function __construct(
        private CommissionService $commission,
        private LoggerInterface $log,
    ) {}

    public function handleNotification(array $payload): Transaksi
    {
        $key = config('services.gpn_payment.server_key');
        if (! $key) {
            $this->log->error('Payment webhook rejected: server key not configured');
            throw new PaymentNotConfiguredException('Payment server key is not configured.');
        }
        if (! Signature::isValid($payload, $key)) {
            $this->log->warning('Payment webhook rejected: invalid signature', ['order_id' => $payload['order_id'] ?? null]);
            throw new InvalidSignatureException;
        }

        $orderId = $payload['order_id'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;

        if (! is_string($orderId) || $orderId === '' || ! is_scalar($grossAmount) || ! is_string($transactionStatus) || $transactionStatus === '') {
            $this->log->warning('Payment webhook rejected: malformed payload', [
                'order_id' => is_scalar($orderId) ? (string) $orderId : null,
            ]);
            throw new InvalidArgumentException('Invalid payment notification payload.');
        }

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            $paymentType = $payload['payment_type'] ?? null;
            if (! is_string($paymentType) || ! in_array($paymentType, array_column(PaymentMethod::cases(), 'value'), true)) {
                $this->log->warning('Payment webhook rejected: invalid payment method', ['order_id' => $orderId]);
                throw new InvalidArgumentException('Invalid payment method.');
            }
        }

        $trx = Transaksi::where('order_id', $orderId)->first();
        if (! $trx) {
            $this->log->warning('Payment webhook rejected: unknown order', ['order_id' => $orderId]);
            throw (new ModelNotFoundException)->setModel(Transaksi::class, [$orderId]);
        }

        if (Signature::gross($trx->total) !== (string) $grossAmount) {
            $this->log->warning('Payment webhook rejected: amount mismatch', [
                'order_id' => $trx->order_id,
                'expected' => Signature::gross($trx->total),
                'received' => (string) $grossAmount,
            ]);
            throw new AmountMismatchException;
        }

        if ($trx->isFinal()) {
            return $trx; // idempotent replay
        }

        return match ($transactionStatus) {
            'settlement', 'capture' => $this->settle($trx, $payload),
            'pending' => $trx,
            'expire' => $this->mark($trx, TransaksiStatus::Expired),
            'cancel' => $this->mark($trx, TransaksiStatus::Cancelled),
            default => $this->mark($trx, TransaksiStatus::Failed), // deny or other failure
        };
    }

    private function settle(Transaksi $trx, array $payload): Transaksi
    {
        return DB::transaction(function () use ($trx, $payload) {
            $trx = Transaksi::whereKey($trx->getKey())->lockForUpdate()->first();
            if ($trx->isFinal()) {
                return $trx;
            }

            $trx->update(['status' => TransaksiStatus::Success]);
            Pembayaran::create([
                'transaksi_id' => $trx->id,
                'method' => $payload['payment_type'],
                'amount' => $trx->total,
                'reference_no' => 'REF-'.strtoupper(Str::random(10)),
                'payload' => $payload,
                'paid_at' => now(),
            ]);

            if ($trx->type === 'iap' && $trx->iap_id) {
                IapOwnership::firstOrCreate(
                    ['user_id' => $trx->user_id, 'iap_id' => $trx->iap_id],
                    ['transaksi_id' => $trx->id]
                );
            } else {
                Library::firstOrCreate(
                    ['user_id' => $trx->user_id, 'game_id' => $trx->game_id],
                    ['transaksi_id' => $trx->id, 'source' => LibrarySource::Purchase]
                );
            }

            $this->commission->snapshot($trx);

            return $trx->refresh();
        });
    }

    private function mark(Transaksi $trx, TransaksiStatus $status): Transaksi
    {
        Transaksi::whereKey($trx->getKey())
            ->where('status', TransaksiStatus::Pending->value)
            ->update(['status' => $status->value]);

        return $trx->refresh();
    }
}
