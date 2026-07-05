<?php

namespace App\Http\Resources\Mobile;

use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A checkout-selectable payment method. Deliberately narrow: credentials/
 * secrets (the encrypted `credentials` array) are NEVER exposed — the client
 * only needs enough to render the option and, post-checkout, the public key is
 * surfaced separately by CheckoutResultResource.
 *
 * @mixin PaymentGateway
 */
class PaymentGatewayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'driver' => $this->driver,
            'display_name' => $this->display_name,
            'mode' => $this->mode,
            'logo_url' => $this->logo_path ? Storage::url($this->logo_path) : null,
            'supports_webhooks' => (bool) $this->supports_webhooks,
        ];
    }
}
