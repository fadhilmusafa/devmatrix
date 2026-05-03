<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'nip' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:30',
    3 => 'unique:teachers,nip',
  ),
  'name' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:120',
  ),
  'email' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:150',
    3 => 'unique:teachers,email',
  ),
  'classe_id' => 
  array (
    0 => 'sometimes',
    1 => 'integer',
  ),
);
    }
}