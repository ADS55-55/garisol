<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrDocumentAck extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime'];
    }
}
