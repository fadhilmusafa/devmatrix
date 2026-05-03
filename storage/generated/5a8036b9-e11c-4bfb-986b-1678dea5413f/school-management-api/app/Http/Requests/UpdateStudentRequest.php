<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'nis' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:30',
    3 => 'unique:students,nis',
  ),
  'name' => 
  array (
    0 => 'sometimes',
    1 => 'string',
    2 => 'max:120',
  ),
  'birth_date' => 
  array (
    0 => 'sometimes',
    1 => 'date',
  ),
  'class_id' => 
  array (
    0 => 'sometimes',
    1 => 'integer',
  ),
);
    }
}