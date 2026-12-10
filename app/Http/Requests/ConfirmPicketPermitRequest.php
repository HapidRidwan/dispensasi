<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPicketPermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isGuruPiket();
    }

    public function rules(): array
    {
        return [
            'approved' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000', 'required_if:approved,0,false'],
            'security_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
