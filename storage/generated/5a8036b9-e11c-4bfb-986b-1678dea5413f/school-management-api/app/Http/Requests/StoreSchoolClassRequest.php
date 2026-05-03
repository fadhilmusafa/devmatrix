<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'name' => 
  array (
    0 => 'required',
    1 => 'string',
    2 => 'max:80',
    3 => 'unique:classes,name',
  ),
  'level' => 
  array (
    0 => 'required',
    1 => 'string',
    2 => 'max:30',
  ),
);
    }
}