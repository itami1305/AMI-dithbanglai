<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    use Auditable;

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'number';

    protected $fillable = ['number', 'name'];
}
