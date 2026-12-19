<?php

namespace App\Models;

class HsnCode extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'cgst_pct' => 'decimal:2',
            'sgst_pct' => 'decimal:2',
            'intra_gst_pct' => 'decimal:2',
            'inter_gst_pct' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
