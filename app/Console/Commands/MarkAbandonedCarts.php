<?php

namespace App\Console\Commands;

use App\Enums\CartStatus;
use App\Models\AbandonedCart;
use App\Models\Cart;
use App\Support\StoreSettings;
use Illuminate\Console\Command;

class MarkAbandonedCarts extends Command
{
    protected $signature = 'carts:mark-abandoned';

    protected $description = 'Flag active carts with no recent activity as abandoned and record them for recovery.';

    public function handle(StoreSettings $settings): int
    {
        $threshold = now()->subHours($settings->abandonedCartThresholdHours());
        $marked = 0;

        Cart::query()
            ->where('status', CartStatus::Active)
            ->whereHas('items')
            ->withMax('items', 'added_at')
            ->cursor()
            ->each(function (Cart $cart) use ($threshold, &$marked) {
                if ($cart->items_max_added_at === null || $cart->items_max_added_at >= $threshold) {
                    return;
                }

                AbandonedCart::create([
                    'cart_id' => $cart->id,
                    'email' => $cart->user?->email ?? $cart->email,
                ]);

                $cart->update(['status' => CartStatus::Abandoned]);
                $marked++;
            });

        $this->info("Marked {$marked} cart(s) abandoned.");

        return self::SUCCESS;
    }
}
