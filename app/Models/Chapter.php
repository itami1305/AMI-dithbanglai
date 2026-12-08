<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'number';

    protected $fillable = ['number', 'name'];
}
