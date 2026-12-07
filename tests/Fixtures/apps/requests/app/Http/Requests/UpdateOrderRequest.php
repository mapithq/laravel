<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateOrderRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('order'));
    }

    public function rules(): array
    {
        return [
            'status' => 'sometimes|string',
        ];
    }
}
