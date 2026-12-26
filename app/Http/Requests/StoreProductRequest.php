<?php

namespace App\Http\Requests;

use App\Support\Demo\DemoCopy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a product (text fields only).
 *
 * Phase 2: used statelessly by the product form before it saves to the
 * demo browser store; nothing is persisted and photos are not uploaded.
 * Phase 3: the same rules back ProductController@store/update.
 */
class StoreProductRequest extends FormRequest
{
    public const STATUSES = ['active', 'draft', 'archived'];

    public const MAX_PRICE = CreatePostDraftRequest::MAX_PRICE;

    public function authorize(): bool
    {
        return true; // Prototype: no authentication yet (Phase 3).
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'description' => ['nullable', 'string', 'max:160'],
            'category' => ['required', Rule::in(CreatePostDraftRequest::CATEGORIES)],
            'price' => ['nullable', 'required_with:promo_price', 'numeric', 'gt:0', 'max:'.self::MAX_PRICE],
            'promo_price' => ['nullable', 'numeric', 'gt:0', 'lt:price'],
            'currency' => ['required', Rule::in(array_keys(DemoCopy::currencies()))],
            'offer' => ['nullable', 'string', 'max:40'],
            'cta' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'photo_count' => ['nullable', 'integer', 'min:0', 'max:4'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('wizard.errors.name_required'),
            'name.min' => __('wizard.errors.name_min'),
            'name.max' => __('wizard.errors.name_max'),
            'description.max' => __('wizard.errors.description_max'),
            'category.*' => __('wizard.errors.category'),
            'price.required_with' => __('wizard.errors.price_needed'),
            'price.numeric' => __('wizard.errors.price_invalid'),
            'price.gt' => __('wizard.errors.price_invalid'),
            'price.max' => __('wizard.errors.price_invalid'),
            'promo_price.numeric' => __('wizard.errors.price_invalid'),
            'promo_price.gt' => __('wizard.errors.price_invalid'),
            'promo_price.lt' => __('wizard.errors.promo_lower'),
            'currency.*' => __('wizard.errors.generic'),
            'offer.max' => __('wizard.errors.offer_max'),
            'cta.max' => __('wizard.errors.cta_max'),
            'status.*' => __('products.errors.status'),
            'photo_count.max' => __('wizard.errors.photos_max'),
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['price', 'promo_price'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $clean = str_replace([' ', "\u{202F}", "\u{00A0}"], '', $value);
                $this->merge([$key => $clean === '' ? null : str_replace(',', '.', $clean)]);
            }
        }
    }
}
