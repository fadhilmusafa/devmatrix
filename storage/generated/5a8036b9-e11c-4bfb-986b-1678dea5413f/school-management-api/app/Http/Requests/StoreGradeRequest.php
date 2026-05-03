<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array (
  'score' => 
  array (
    0 => 'required',
    1 => 'numeric',
  ),
  'semester' => 
  array (
    0 => 'required',
    1 => 'in:ganjil,genap',
  ),
  'student_id' => 
  array (
    0 => 'nullable',
    1 => 'integer',
  ),
  'subject_id' => 
  array (
    0 => 'nullable',
    1 => 'integer',
  ),
);
    }
}