<?php

namespace App\Http\Requests;

use App\Support\Demo\DemoAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Stateless validation of the demo account settings (Phase 2). Only the
 * whitelisted fields are returned; no password or credential field exists.
 */
class UpdateAccountSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'min:2', 'max:60', 'not_regex:/[\x00-\x1F<>]/u'],
            'role' => ['nullable', 'string', 'max:40', 'not_regex:/[\x00-\x1F<>]/u'],
            'avatar_color' => ['required', Rule::in(DemoAccount::AVATAR_COLORS)],
            'prefs' => ['required', 'array'],
            'prefs.text_size' => ['required', Rule::in(DemoAccount::TEXT_SIZES)],
            'prefs.density' => ['required', Rule::in(DemoAccount::DENSITIES)],
            'prefs.motion' => ['required', Rule::in(DemoAccount::MOTIONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'display_name.required' => __('settings.errors.name_required'),
            'display_name.min' => __('settings.errors.name_min'),
            'display_name.max' => __('settings.errors.name_max'),
            'display_name.not_regex' => __('settings.errors.chars'),
            'role.max' => __('settings.errors.role_max'),
            'role.not_regex' => __('settings.errors.chars'),
            'avatar_color' => __('settings.errors.invalid'),
            'prefs.*' => __('settings.errors.invalid'),
        ];
    }
}
