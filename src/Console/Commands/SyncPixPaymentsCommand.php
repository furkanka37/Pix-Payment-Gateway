<?php

namespace Botble\PIX\Console\Commands;

use Botble\Base\Facades\BaseHelper;
use Botble\PIX\Models\PixTransaction;
use Botble\PIX\Services\Gateways\PixPaymentService;
use Illuminate\Console\Command;

class SyncPixPaymentsCommand extends Command
{
    protected $signature = 'pix:sync {--limit=50 : Max transactions to process}';

    protected $description = 'Sync pending Pix transactions (poll providers and mark as paid/expired).';

    public function handle(PixPaymentService $service): int
    {
        $limit = (int) $this->option('limit');
        $limit = $limit > 0 ? $limit : 50;

        $items = PixTransaction::query()
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subDay())
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $processed = 0;

        foreach ($items as $tx) {
            try {
                $service->refreshStatus($tx);
                $processed++;
            } catch (\Throwable $e) {
                BaseHelper::logError($e);
            }
        }

        $this->info('Processed: ' . $processed);

        return self::SUCCESS;
    }
}
