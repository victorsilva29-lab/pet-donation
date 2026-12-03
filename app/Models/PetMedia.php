<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PetMedia extends Model
{
    protected $fillable = ['pet_id', 'type', 'path', 'is_cover'];

    public function pet()
    {
        return $this->belongsTo(Pet::class);
    }
}
