<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reglage extends Model
{
    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['cle', 'valeur'];

    protected function casts(): array
    {
        return ['valeur' => 'json'];
    }
}
