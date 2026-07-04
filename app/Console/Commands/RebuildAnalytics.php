<?php

namespace App\Console\Commands;

use App\Enums\PaymentState;
use App\Models\Order;
use App\Models\OrderStat;
use App\Models\ProductLookup;
use App\Support\Money;
use Illuminate\Console\Command;

class RebuildAnalytics extends Command
{
    protected $signature = 'analytics:rebuild {--from=} {--to=}';

    protected $description = 'Rebuild the order_stats/product_lookup reporting tables from orders. Safe to rerun (upserts by order/order-item).';

    public function handle(): int
    {
        $query = Order::query()->with(['items', 'payments']);

        if ($from = $this->option('from')) {
            $query->where('placed_at', '>=', $from);
        }

        if ($to = $this->option('to')) {
            $query->where('placed_at', '<=', $to);
        }

        $orders = 0;
        $items = 0;

        $query->cursor()->each(function (Order $order) use (&$orders, &$items) {
            $date = $order->placed_at?->toDateString() ?? $order->created_at->toDateString();
            $paidPayment = $order->payments->firstWhere('state', PaymentState::Paid);

            OrderStat::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'date' => $date,
                    'status' => $order->status->value,
                    'customer_id' => $order->user_id,
                    'gateway_code' => $paidPayment?->gateway_code,
                    'net_total_paise' => $order->items_subtotal_paise->subtract($order->discount_total_paise),
                    'tax_paise' => $order->tax_total_paise,
                    'shipping_paise' => $order->shipping_total_paise,
                    'discount_paise' => $order->discount_total_paise,
                    'refund_paise' => $order->refunded_total_paise,
                    'num_items' => $order->items->sum('quantity'),
                ],
            );
            $orders++;

            foreach ($order->items as $item) {
                ProductLookup::updateOrCreate(
                    ['order_item_id' => $item->id],
                    [
                        'product_id' => $item->product_id,
                        'variant_id' => $item->product_variant_id,
                        'date' => $date,
                        'customer_id' => $order->user_id,
                        'quantity' => $item->quantity,
                        'net_revenue_paise' => $item->line_total_paise->subtract($item->discount_paise ?? Money::zero()),
                        'coupon_code' => $order->coupon_code,
                    ],
                );
                $items++;
            }
        });

        $this->info("Rebuilt analytics for {$orders} order(s), {$items} order item(s).");

        return self::SUCCESS;
    }
}
