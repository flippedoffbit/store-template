<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Marketing\Services\ReferralService;
use App\Domain\Storefront\Services\CartResolver;
use App\Enums\ReferralStatus;
use App\Http\Requests\Mobile\LoginRequest;
use App\Http\Requests\Mobile\RegisterRequest;
use App\Http\Resources\Mobile\UserResource;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Token-based (Sanctum) mirror of the Livewire Auth components. Login/Register
 * issue a personal-access token instead of starting a session; the guest cart
 * (identified by the X-Cart-Token header) is folded into the account exactly
 * like the web Login-event listener does.
 */
class AuthController extends MobileController
{
    public function __construct(private readonly CartResolver $cartResolver) {}

    public function register(RegisterRequest $request, ReferralService $referrals): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
        ]);

        // Referral capture — parity with Auth\Register: only a still-pending code links.
        if (! empty($data['ref'])) {
            $referral = Referral::query()
                ->where('code', $data['ref'])
                ->where('status', ReferralStatus::Pending)
                ->first();

            if ($referral) {
                $referrals->linkSignup($referral, $user);
            }
        }

        return $this->issueToken($request, $user, $data['device_name'] ?? null, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        return $this->issueToken($request, $user, $data['device_name'] ?? null);
    }

    public function logout(Request $request): JsonResponse
    {
        // Revoke only the token that made this request (per-device logout).
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Result intentionally ignored — never disclose whether the email exists.
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'If an account exists for that email, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password)])->save();
                // Password changed → invalidate every issued token.
                $user->tokens()->delete();
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Your password has been reset.']);
    }

    private function issueToken(Request $request, User $user, ?string $deviceName, int $status = 200): JsonResponse
    {
        // Fold any guest cart carried in the X-Cart-Token header into the account.
        $guestToken = $request->header(self::CART_TOKEN_HEADER);
        if ($guestToken) {
            $this->cartResolver->mergeGuestCartIntoUser($guestToken, $user);
        }

        $token = $user->createToken($deviceName ?: 'mobile')->plainTextToken;
        $cart = $this->cartResolver->resolveForApi($user, null);

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
            'cart_token' => $cart->session_token,
        ], $status);
    }
}
