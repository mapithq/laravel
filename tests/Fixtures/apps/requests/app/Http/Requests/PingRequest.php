<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PingRequest extends FormRequest
{
    public function rules(): array
    {
        $field = 'dynamic';

        return [
            'message' => 'string',
            $field => 'required',
        ];
    }
}
