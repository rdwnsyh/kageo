<?php

namespace App\Rules;

use Closure;
use Illuminate\Support\Facades\Http;
use Illuminate\Contracts\Validation\ValidationRule;

class ReChaptcha implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $response = Http::get('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => config('GOOGLE_RECAPTCHA_SECRET'),
            'response' => $value
        ])->json();

        if (! $response->json('success')) {
            $fail('The reCAPTCHA verification failed. Please try again.');
        }
        dd($response);
    }
}
