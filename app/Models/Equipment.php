<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['codigo', 'tipo', 'cliente', 'estado', 'fecha_entrega'])]
class Equipment extends Model
{
    protected $table = 'equipos';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date:Y-m-d',
        ];
    }
}
