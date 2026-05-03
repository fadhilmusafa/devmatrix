<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $table = 'subjects';

    protected $fillable = array (
  0 => 'code',
  1 => 'name',
);

    protected $casts = array (
);

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'subject_id');
    }

}