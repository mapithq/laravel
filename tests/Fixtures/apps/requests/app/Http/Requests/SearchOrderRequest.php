<?php

namespace App\Http\Requests;

class SearchOrderRequest extends BaseRequest
{
    public function rules(): array
    {
        return ['q' => 'nullable|string'];
    }
}
