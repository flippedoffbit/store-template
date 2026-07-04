<?php

namespace App\Livewire\Storefront\Auth;

use App\Domain\Marketing\Services\ReferralService;
use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('theme::layouts.guest')]
class Register extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email|max:255|unique:users,email')]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Url(as: 'ref')]
    public string $ref = '';

    protected function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::default()],
        ];
    }

    public function submit()
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
        ]);

        Auth::login($user);

        session()->regenerate();

        if ($this->ref !== '') {
            $referral = Referral::query()->where('code', $this->ref)->where('status', ReferralStatus::Pending)->first();

            if ($referral !== null) {
                app(ReferralService::class)->linkSignup($referral, $user);
            }
        }

        return redirect()->route('home');
    }

    public function render()
    {
        return view('theme::pages.auth.register');
    }
}
