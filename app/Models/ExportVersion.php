<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportVersion extends Model
{
    protected $fillable = [
        'locale',
        'version',
        'last_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'last_updated_at' => 'datetime',
        ];
    }
}
