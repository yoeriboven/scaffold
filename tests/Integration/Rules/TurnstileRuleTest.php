<?php

declare(strict_types=1);

use App\Rules\TurnstileRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    config(['services.turnstile.enabled' => true]);
});

function validateTurnstile(): Illuminate\Validation\Validator
{
    return Validator::make(
        ['cf-turnstile-response' => 'token'],
        ['cf-turnstile-response' => new TurnstileRule],
    );
}

function fakeCloudflare(array $body): void
{
    Http::fake(['challenges.cloudflare.com/*' => Http::response($body)]);
}

test('passes when Cloudflare accepts the token', function () {
    fakeCloudflare(['success' => true, 'error-codes' => []]);

    expect(validateTurnstile()->passes())->toBeTrue();
});

test('fails when Cloudflare rejects the token without error codes', function () {
    fakeCloudflare(['success' => false, 'error-codes' => []]);

    $validator = validateTurnstile();

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->get('cf-turnstile-response'))
        ->toBe(['The CAPTCHA failed. Please try again.']);
});

test('fails instead of crashing when the response has no error codes at all', function () {
    fakeCloudflare(['success' => false]);

    $validator = validateTurnstile();

    expect($validator->errors()->get('cf-turnstile-response'))
        ->toBe(['The CAPTCHA failed. Please try again.']);
});

test('shows only the generic message in production', function () {
    app()->instance('env', 'production');
    fakeCloudflare(['success' => false, 'error-codes' => ['invalid-input-response']]);

    $validator = validateTurnstile();

    expect($validator->errors()->get('cf-turnstile-response'))
        ->toBe(['The CAPTCHA failed. Please try again.']);
});

test('explains the first error code outside production', function () {
    fakeCloudflare(['success' => false, 'error-codes' => ['invalid-input-response', 'bad-request']]);

    $validator = validateTurnstile();

    expect($validator->errors()->get('cf-turnstile-response'))
        ->toBe(['The response parameter is invalid or has expired.']);
});

test('skips the check without calling Cloudflare when Turnstile is turned off', function () {
    config(['services.turnstile.enabled' => false]);
    Http::fake();

    expect(validateTurnstile()->passes())->toBeTrue();

    Http::assertNothingSent();
});
