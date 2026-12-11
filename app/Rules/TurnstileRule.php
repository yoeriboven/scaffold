<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

class TurnstileRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (config('services.turnstile.secret') === '') {
            return;
        }

        $response = Http::retry(3, 100)
            ->asForm()
            ->acceptJson()
            ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret'),
                'response' => $value,
            ]);

        if ($response->json('success') === true) {
            return;
        }

        if (app()->isProduction()) {
            $fail('The CAPTCHA failed. Please try again.');
        }

        foreach ($response->json('error-codes') as $errorCode) {
            $fail(match ($errorCode) {
                'missing-input-secret' => 'The secret parameter was not passed.',
                'invalid-input-secret' => 'The secret parameter was invalid or did not exist.',
                'missing-input-response' => 'The response parameter was not passed.',
                'invalid-input-response' => 'The response parameter is invalid or has expired.',
                'bad-request' => 'The request was rejected because it was malformed.',
                'timeout-or-duplicate' => 'The response parameter has already been validated before.',
                'internal-error' => 'An internal error happened while validating the response.',
                default => 'An unexpected error occurred.',
            });
        }
    }
}
