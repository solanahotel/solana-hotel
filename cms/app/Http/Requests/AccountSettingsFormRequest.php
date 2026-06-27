<?php

namespace App\Http\Requests;

use App\Rules\GoogleRecaptchaRule;
use App\Rules\WebsiteWordfilterRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;

class AccountSettingsFormRequest extends FormRequest
{
    public function rules(): array
    {
        // Wallet (mail) and username are read-only and never updatable from account settings,
        // so they are intentionally NOT accepted here. Only the motto can be changed.
        return [
            'motto' => ['nullable', 'string', 'max:127', new WebsiteWordfilterRule],
            'g-recaptcha-response' => [new GoogleRecaptchaRule],
            'cf-turnstile-response' => [app(Turnstile::class)],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
