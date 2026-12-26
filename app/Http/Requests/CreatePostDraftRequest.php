<?php

namespace App\Http\Requests;

use App\Support\Demo\DemoCopy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the creation wizard's brief (text fields only).
 *
 * Phase 2: used by a stateless endpoint — nothing is stored and no files
 * are uploaded (photos stay in the browser). Phase 3 reuses these rules
 * when the brief is persisted as a content project.
 */
class CreatePostDraftRequest extends FormRequest
{
    public const CATEGORIES = ['perfume', 'fashion', 'restaurant', 'realestate', 'services', 'education', 'electronics'];

    public const STYLES = ['auto', 'elegant', 'modern', 'minimal', 'bold', 'warm', 'fresh'];

    public const MAX_PRICE = 100000000;

    public function authorize(): bool
    {
        return true; // Prototype: no authentication yet (Phase 3).
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(self::CATEGORIES)],

            'product.name' => ['required', 'string', 'min:2', 'max:60'],
            'product.description' => ['nullable', 'string', 'max:160'],
            'product.price' => ['nullable', 'required_with:product.promo_price', 'numeric', 'gt:0', 'max:'.self::MAX_PRICE],
            'product.promo_price' => ['nullable', 'numeric', 'gt:0', 'lt:product.price'],
            'product.currency' => ['required', Rule::in(array_keys(DemoCopy::currencies()))],
            'product.offer' => ['nullable', 'string', 'max:40'],
            'product.cta' => ['nullable', 'string', 'max:30'],
            'product.photo_count' => ['nullable', 'integer', 'min:0', 'max:4'],

            'prefs.language' => ['required', Rule::in(array_keys(config('creatorflow.content_languages')))],
            'prefs.objective' => ['required', Rule::in(DemoCopy::OBJECTIVES)],
            'prefs.format' => ['required', Rule::in(array_keys(config('creatorflow.formats')))],
            'prefs.style' => ['required', Rule::in(self::STYLES)],
            'prefs.instructions' => ['nullable', 'string', 'max:300'],
            'prefs.tone' => ['nullable', Rule::in(\App\Support\Demo\DemoBusiness::TONES)],
            'prefs.brand_colors' => ['nullable', Rule::in(['profile', 'category'])],
            'prefs.contact' => ['nullable', Rule::in(\App\Support\Demo\DemoBusiness::AD_CONTACTS)],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => __('wizard.errors.category'),
            'category.in' => __('wizard.errors.category'),
            'product.name.required' => __('wizard.errors.name_required'),
            'product.name.min' => __('wizard.errors.name_min'),
            'product.name.max' => __('wizard.errors.name_max'),
            'product.description.max' => __('wizard.errors.description_max'),
            'product.price.required_with' => __('wizard.errors.price_needed'),
            'product.price.numeric' => __('wizard.errors.price_invalid'),
            'product.price.gt' => __('wizard.errors.price_invalid'),
            'product.price.max' => __('wizard.errors.price_invalid'),
            'product.promo_price.numeric' => __('wizard.errors.price_invalid'),
            'product.promo_price.gt' => __('wizard.errors.price_invalid'),
            'product.promo_price.lt' => __('wizard.errors.promo_lower'),
            'product.currency.*' => __('wizard.errors.generic'),
            'product.offer.max' => __('wizard.errors.offer_max'),
            'product.cta.max' => __('wizard.errors.cta_max'),
            'product.photo_count.max' => __('wizard.errors.photos_max'),
            'prefs.*.required' => __('wizard.errors.generic'),
            'prefs.*.in' => __('wizard.errors.generic'),
            'prefs.instructions.max' => __('wizard.errors.instructions_max'),
        ];
    }

    protected function prepareForValidation(): void
    {
        // Accept "1 200,50" style input from the form.
        $product = $this->input('product', []);
        foreach (['price', 'promo_price'] as $key) {
            if (isset($product[$key]) && is_string($product[$key])) {
                $clean = str_replace([' ', "\u{202F}", "\u{00A0}"], '', $product[$key]);
                $product[$key] = $clean === '' ? null : str_replace(',', '.', $clean);
            }
        }
        $this->merge(['product' => $product]);
    }
}
