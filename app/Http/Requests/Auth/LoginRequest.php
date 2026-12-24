<?php

namespace App\Http\Requests\Auth;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\LoginAttemptService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $loginAttempts = app(LoginAttemptService::class);
        $email = mb_strtolower(trim((string) $this->input('email', '')));

        if (! Auth::attempt(['email' => $email, 'password' => (string) $this->input('password', '')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            $loginAttempts->record(
                request: $this,
                email: $email,
                status: LoginAttempt::STATUS_FAILED,
                failureReason: 'invalid_credentials',
            );

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = Auth::user();
        $loginAttempts->record(
            request: $this,
            email: $user instanceof User ? $user->email : $email,
            status: LoginAttempt::STATUS_SUCCESS,
            user: $user instanceof User ? $user : null,
        );
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        app(LoginAttemptService::class)->record(
            request: $this,
            email: (string) $this->input('email', ''),
            status: LoginAttempt::STATUS_THROTTLED,
            failureReason: 'rate_limited',
        );

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $clientIp = app(LoginAttemptService::class)->resolveClientIp($this) ?? (string) $this->ip();

        return Str::transliterate(Str::lower(trim((string) $this->input('email', ''))).'|'.$clientIp);
    }
}
