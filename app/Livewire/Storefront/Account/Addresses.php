<?php

namespace App\Livewire\Storefront\Account;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('theme::layouts.app')]
class Addresses extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $label = '';

    public string $name = '';

    public string $line1 = '';

    public string $line2 = '';

    public string $city = '';

    public string $state = '';

    public string $state_code = '';

    public string $pincode = '';

    public string $country = 'IN';

    public string $phone = '';

    public string $gstin = '';

    protected function rules(): array
    {
        return [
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
        ];
    }

    public function addNew(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $addressId): void
    {
        $address = auth()->user()->addresses()->findOrFail($addressId);

        $this->editingId = $address->id;
        $this->label = $address->label ?? '';
        $this->name = $address->name;
        $this->line1 = $address->line1;
        $this->line2 = $address->line2 ?? '';
        $this->city = $address->city;
        $this->state = $address->state;
        $this->state_code = $address->state_code ?? '';
        $this->pincode = $address->pincode;
        $this->country = $address->country;
        $this->phone = $address->phone ?? '';
        $this->gstin = $address->gstin ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            $address = auth()->user()->addresses()->findOrFail($this->editingId);
            $address->update($data);
        } else {
            auth()->user()->addresses()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $addressId): void
    {
        auth()->user()->addresses()->where('id', $addressId)->delete();
    }

    public function makeDefaultBilling(int $addressId): void
    {
        DB::transaction(function () use ($addressId) {
            $user = auth()->user();
            $address = $user->addresses()->find($addressId);

            if (! $address) {
                return;
            }

            $user->addresses()->where('id', '!=', $addressId)->update(['is_default_billing' => false]);
            $address->update(['is_default_billing' => true]);

            // User only declares name/email/password as mass-assignable (see
            // the #[Fillable] attribute on App\Models\User), so this pointer
            // must be set directly rather than via update()/fill().
            $user->default_billing_address_id = $addressId;
            $user->save();
        });
    }

    public function makeDefaultShipping(int $addressId): void
    {
        DB::transaction(function () use ($addressId) {
            $user = auth()->user();
            $address = $user->addresses()->find($addressId);

            if (! $address) {
                return;
            }

            $user->addresses()->where('id', '!=', $addressId)->update(['is_default_shipping' => false]);
            $address->update(['is_default_shipping' => true]);

            $user->default_shipping_address_id = $addressId;
            $user->save();
        });
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'label', 'name', 'line1', 'line2', 'city', 'state', 'state_code', 'pincode', 'phone', 'gstin']);
        $this->country = 'IN';
    }

    public function render()
    {
        return view('theme::pages.account.addresses', [
            'addresses' => auth()->user()->addresses()
                ->orderByDesc('is_default_billing')
                ->orderByDesc('is_default_shipping')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
