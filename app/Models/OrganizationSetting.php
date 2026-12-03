<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationSetting extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'address', 'opening_hours'];

    public static function current(): self
    {
        return self::find(1) ?? new self;
    }
}
