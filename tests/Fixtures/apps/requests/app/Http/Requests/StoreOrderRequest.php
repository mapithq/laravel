<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Rules\Uppercase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            'status' => ['required', Rule::in(['pending', 'paid'])],
            'reference' => ['required', Rule::unique('orders', 'reference'), new Uppercase],
            'coupon' => ['nullable', Rule::exists('coupons', 'code')->where('active', true)],
            'note' => ['nullable', function ($attribute, $value, $fail) {}],
            'total' => ['required', 'numeric', 'min:'.config('shop.min')],
        ];
    }
}
