<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = ['name', 'phone', 'interest', 'course', 'package', 'note', 'source', 'idempotency_key'];
}
