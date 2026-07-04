<?php

namespace App\Livewire\Storefront\Auth;

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('theme::layouts.guest')]
class ForgotPassword extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    public ?string $status = null;

    public function submit()
    {
        $this->validate();

        Password::sendResetLink(['email' => $this->email]);

        // Always show a generic message regardless of the broker's actual
        // result so we don't leak whether an account exists for this email.
        $this->status = __("If an account exists for that email address, we've sent a password reset link.");
    }

    public function render()
    {
        return view('theme::pages.auth.forgot-password');
    }
}
