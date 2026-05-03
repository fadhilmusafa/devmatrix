<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'code' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:30',
    3 => 'unique:subjects,code',
  ),
  'name' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:120',
  ),
);
    }
}