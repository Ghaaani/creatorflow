<?php

namespace App\Http\Requests;

use App\Support\Demo\DemoBusiness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a business profile (text fields only).
 *
 * Phase 2: used by a stateless endpoint before the browser saves the profile
 * to its demo store; nothing is stored and the logo is never uploaded.
 * Phase 3: backs BusinessProfileController@update with the same rules.
 */
class StoreBusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Prototype: no authentication yet (Phase 3).
    }

    public function rules(): array
    {
        $hex = 'regex:/^#[0-9A-Fa-f]{6}$/';
        $handle = 'regex:/^[A-Za-z0-9._]{1,50}$/';

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'category' => ['required', Rule::in(CreatePostDraftRequest::CATEGORIES)],
            'tagline' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'brand.mode' => ['required', Rule::in(['auto', 'custom'])],
            'brand.primary' => ['nullable', 'required_if:brand.mode,custom', $hex],
            'brand.secondary' => ['nullable', $hex],
            'brand.accent' => ['nullable', $hex],
            'contact.phone' => ['nullable', 'string', 'max:25', 'regex:/^[+\d][\d ()-]{5,24}$/'],
            'contact.whatsapp' => ['nullable', 'string', 'max:25', 'regex:/^\+[1-9][\d ]{7,20}$/'],
            'contact.email' => ['nullable', 'email:rfc', 'max:120'],
            'contact.website' => ['nullable', 'url:http,https', 'max:200'],
            'address' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'social.facebook' => ['nullable', $handle],
            'social.instagram' => ['nullable', $handle],
            'social.tiktok' => ['nullable', $handle],
            'social.other' => ['nullable', 'url:http,https', 'max:200'],
            'language' => ['nullable', Rule::in(array_keys(config('creatorflow.content_languages')))],
            'tone' => ['required', Rule::in(DemoBusiness::TONES)],
            'ad_contact' => ['required', Rule::in(DemoBusiness::AD_CONTACTS)],
            'audience' => ['nullable', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:300'],
            'has_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('business.errors.name_required'),
            'name.min' => __('business.errors.name_min'),
            'name.max' => __('business.errors.name_max'),
            'category.*' => __('wizard.errors.category'),
            'brand.*.required_if' => __('business.errors.color_required'),
            'brand.*.regex' => __('business.errors.color'),
            'contact.phone.*' => __('business.errors.phone'),
            'contact.whatsapp.*' => __('business.errors.whatsapp'),
            'contact.email.*' => __('business.errors.email'),
            'contact.website.*' => __('business.errors.url'),
            'social.other.*' => __('business.errors.url'),
            'social.*.regex' => __('business.errors.social'),
            '*.max' => __('business.errors.too_long'),
            'tone.*' => __('wizard.errors.generic'),
            'ad_contact.*' => __('wizard.errors.generic'),
            'language.*' => __('wizard.errors.generic'),
        ];
    }
}
