<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportRequest extends FormRequest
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
    0 => 'sometimes',
    1 => 'in:ganjil,genap',
  ),
  'notes' => 
  array (
    0 => 'sometimes',
    1 => 'string',
  ),
  'student_id' => 
  array (
    0 => 'sometimes',
    1 => 'integer',
  ),
);
    }
}