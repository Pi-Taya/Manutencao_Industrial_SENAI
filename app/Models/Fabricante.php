<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fabricante extends Model
{
    protected $table = 'fabricantes';

    protected $primaryKey = 'id_fabricante';

    public $timestamps = false;

    protected $fillable = ['nome_fabricante', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function maquinas(): HasMany
    {
        return $this->hasMany(Maquina::class, 'id_fabricante', 'id_fabricante');
    }

    public function modelos(): HasMany
    {
        return $this->hasMany(Modelo::class, 'id_fabricante', 'id_fabricante');
    }
}
