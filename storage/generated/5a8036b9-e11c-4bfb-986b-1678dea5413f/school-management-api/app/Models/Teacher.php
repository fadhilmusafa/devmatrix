<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $table = 'teachers';

    protected $fillable = array (
  0 => 'nip',
  1 => 'name',
  2 => 'email',
  3 => 'classe_id',
);

    protected $casts = array (
  'classe_id' => 'integer',
);

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'classe_id');
    }

}