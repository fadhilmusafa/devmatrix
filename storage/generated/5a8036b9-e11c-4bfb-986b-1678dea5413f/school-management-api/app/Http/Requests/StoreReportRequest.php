<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'semester' => 
  array (
    0 => 'required',
    1 => 'in:ganjil,genap',
  ),
  'notes' => 
  array (
    0 => 'nullable',
    1 => 'string',
  ),
  'student_id' => 
  array (
    0 => 'nullable',
    1 => 'integer',
  ),
);
    }
}