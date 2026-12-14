<?php

namespace Webkul\Marketplace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape validation only — ownership, listing, vendor status, Bagisto
 * inventory and configurable option checks are enforced by
 * MarketplaceCartService and Bagisto's cart. `vendor_product_id` is
 * optional and only kept for backward compatibility with old forms.
 */
class AddVendorOfferToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'vendor_product_id' => ['nullable', 'integer'],
            'selected_configurable_option' => ['nullable', 'integer'],
            'super_attribute' => ['nullable', 'array'],
        ];
    }
}
