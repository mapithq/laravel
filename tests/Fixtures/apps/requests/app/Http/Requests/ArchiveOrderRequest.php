<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArchiveOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return false;
    }

    public function rules(): array
    {
        return array_merge(['reason' => 'required|string'], $this->extra());
    }

    private function extra(): array
    {
        return [];
    }
}
