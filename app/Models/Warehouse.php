<?php

namespace App\Models;

class Warehouse extends BusinessModel
{
    public function locations()
    {
        return $this->hasMany(StorageLocation::class);
    }
}
