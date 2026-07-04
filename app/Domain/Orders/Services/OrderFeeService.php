<?php

namespace App\Domain\Orders\Services;

use App\Domain\Orders\Exceptions\OrderNotEditableException;
use App\Models\Order;
use App\Models\OrderFee;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class OrderFeeService
{
    public function addFee(Order $order, string $name, Money $amount, ?Money $tax = null, bool $taxable = false): OrderFee
    {
        if (! $order->is_editable) {
            throw OrderNotEditableException::forOrder($order);
        }

        $tax ??= Money::zero();

        return DB::transaction(function () use ($order, $name, $amount, $tax, $taxable) {
            $fee = $order->fees()->create([
                'name' => $name,
                'amount_paise' => $amount,
                'tax_paise' => $tax,
                'taxable' => $taxable,
            ]);

            $total = $amount->add($tax);
            $order->fee_total_paise = $order->fee_total_paise->add($total);
            $order->grand_total_paise = $order->grand_total_paise->add($total);
            $order->save();

            return $fee;
        });
    }
}
