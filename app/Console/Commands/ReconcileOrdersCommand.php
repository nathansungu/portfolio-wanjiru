<?php

namespace App\Console\Commands;

use App\Actions\Shop\ReconcilePendingOrders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:reconcile')]
#[Description('Settle pending M-Pesa orders whose callback never arrived')]
class ReconcileOrdersCommand extends Command
{
    public function handle(ReconcilePendingOrders $action): int
    {
        $this->info('Settled '.$action->handle().' pending order(s).');

        return self::SUCCESS;
    }
}
