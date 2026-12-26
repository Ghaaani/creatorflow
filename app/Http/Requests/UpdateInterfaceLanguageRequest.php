<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterfaceLanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ui_locale' => ['required', Rule::in(['auto', ...array_keys(config('creatorflow.ui_locales'))])],
        ];
    }

    public function messages(): array
    {
        return ['ui_locale' => __('settings.errors.locale')];
    }
}
