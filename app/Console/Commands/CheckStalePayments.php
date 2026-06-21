<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('payments:check-stale')]
#[Description('Belirli bir süre güncellenmeyen askıda kalan ödemeleri tespit eder ve toparlar')]
class CheckStalePayments extends Command
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $staleMinutes = 5;

        $stalePayments = Payment::where('status', 'pending')
            ->where('updated_at', '<', now()->subMinutes($staleMinutes))
            ->get();

        $this->info("Bulunan askıda kalmış ödeme sayısı: {$stalePayments->count()}");

        foreach ($stalePayments as $payment) {
            $order = $payment->order;

            $payment->status = 'failed';
            $payment->save();

            $previousStatus = $order->status;
            $order->status = 'payment_failed';
            $order->save();

            $this->orderService->releaseStock($order);
            $this->orderService->logStateChange(
                $order,
                $previousStatus,
                'payment_failed',
                'system',
                ['reason' => 'stale_payment_timeout']
            );

            Log::warning('Askıda kalan ödeme toparlandı', [
                'order_id'   => $order->id,
                'payment_id' => $payment->id,
            ]);

            $this->line("Sipariş #{$order->id} toparlandı, durumu payment_failed yapıldı.");
        }

        $this->info('İşlem tamamlandı.');
    }
}