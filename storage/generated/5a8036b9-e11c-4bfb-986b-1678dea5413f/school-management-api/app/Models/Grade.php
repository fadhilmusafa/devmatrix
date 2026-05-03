<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    protected $table = 'grades';

    protected $fillable = array (
  0 => 'score',
  1 => 'semester',
  2 => 'student_id',
  3 => 'subject_id',
);

    protected $casts = array (
  'score' => 'decimal:2',
  'student_id' => 'integer',
  'subject_id' => 'integer',
);

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

}