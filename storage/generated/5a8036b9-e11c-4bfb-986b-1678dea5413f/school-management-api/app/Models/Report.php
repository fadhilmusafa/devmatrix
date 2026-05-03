<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $table = 'reports';

    protected $fillable = array (
  0 => 'semester',
  1 => 'notes',
  2 => 'student_id',
);

    protected $casts = array (
  'student_id' => 'integer',
);

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

}