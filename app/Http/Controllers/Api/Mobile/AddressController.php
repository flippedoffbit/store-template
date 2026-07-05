<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Token-based mirror of the Livewire Account\Addresses component. Everything is
 * scoped to the authenticated user's addresses() relation so ownership is
 * enforced structurally — a foreign id simply 404s.
 */
class AddressController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default_billing')
            ->orderByDesc('is_default_shipping')
            ->orderByDesc('id')
            ->get();

        return AddressResource::collection($addresses);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $address = $request->user()->addresses()->create($data);

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $address): AddressResource
    {
        return new AddressResource($this->find($request, $address));
    }

    public function update(Request $request, int $address): AddressResource
    {
        $model = $this->find($request, $address);

        $model->update($this->validated($request));

        return new AddressResource($model);
    }

    public function destroy(Request $request, int $address): JsonResponse
    {
        $this->find($request, $address)->delete();

        return response()->json(['message' => 'Address deleted.']);
    }

    public function makeDefaultBilling(Request $request, int $address): AddressResource
    {
        $model = $this->find($request, $address);

        DB::transaction(function () use ($request, $model): void {
            $user = $request->user();
            $user->addresses()->where('id', '!=', $model->id)->update(['is_default_billing' => false]);
            $model->update(['is_default_billing' => true]);

            $user->default_billing_address_id = $model->id;
            $user->save();
        });

        return new AddressResource($model->refresh());
    }

    public function makeDefaultShipping(Request $request, int $address): AddressResource
    {
        $model = $this->find($request, $address);

        DB::transaction(function () use ($request, $model): void {
            $user = $request->user();
            $user->addresses()->where('id', '!=', $model->id)->update(['is_default_shipping' => false]);
            $model->update(['is_default_shipping' => true]);

            $user->default_shipping_address_id = $model->id;
            $user->save();
        });

        return new AddressResource($model->refresh());
    }

    private function find(Request $request, int $id): Address
    {
        return $request->user()->addresses()->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        // Mirror the component's `country = 'IN'` default when omitted.
        if ($request->input('country') === null) {
            $request->merge(['country' => 'IN']);
        }

        return $request->validate([
            'label' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'pincode' => ['required', 'string', 'max:10'],
            'country' => ['required', 'string', 'max:2'],
            'phone' => ['nullable', 'string', 'max:20'],
            'gstin' => ['nullable', 'string', 'max:20'],
        ]);
    }
}
