<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $table = 'students';

    protected $fillable = array (
  0 => 'nis',
  1 => 'name',
  2 => 'birth_date',
  3 => 'class_id',
);

    protected $casts = array (
  'birth_date' => 'date',
  'class_id' => 'integer',
);

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'student_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'student_id');
    }

}