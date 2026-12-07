<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasskeyOnlyLoginRequest extends FormRequest
{
    /** Only authenticated users may change this account security setting. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Accept an explicit boolean indicating whether password login should be disabled. */
    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean']];
    }
}
