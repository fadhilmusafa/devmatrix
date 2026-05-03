<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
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
    0 => 'required',
    1 => 'string',
    2 => 'max:30',
    3 => 'unique:students,nis',
  ),
  'name' => 
  array (
    0 => 'required',
    1 => 'string',
    2 => 'max:120',
  ),
  'birth_date' => 
  array (
    0 => 'nullable',
    1 => 'date',
  ),
  'class_id' => 
  array (
    0 => 'nullable',
    1 => 'integer',
  ),
);
    }
}