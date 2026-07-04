<?php

namespace App\Livewire\Storefront\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('theme::layouts.guest')]
class ResetPassword extends Component
{
    public string $token = '';

    #[Validate('required|email')]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $error = null;

    public function mount(string $token): void
    {
        $this->token = $token;
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::default()],
        ];
    }

    public function submit()
    {
        $this->validate();

        $status = Password::reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function ($user, $password) {
                $user->forceFill(['password' => $password])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->error = __('This password reset link is invalid or has expired.');

            return null;
        }

        return redirect()->route('login')->with('status', __('Your password has been reset.'));
    }

    public function render()
    {
        return view('theme::pages.auth.reset-password');
    }
}
