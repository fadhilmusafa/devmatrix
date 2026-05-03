<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGradeRequest extends FormRequest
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
    0 => 'sometimes',
    1 => 'numeric',
  ),
  'semester' => 
  array (
    0 => 'sometimes',
    1 => 'in:ganjil,genap',
  ),
  'student_id' => 
  array (
    0 => 'sometimes',
    1 => 'integer',
  ),
  'subject_id' => 
  array (
    0 => 'sometimes',
    1 => 'integer',
  ),
);
    }
}