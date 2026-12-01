<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentEditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }
}
