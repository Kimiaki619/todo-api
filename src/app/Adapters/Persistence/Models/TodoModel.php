<?php

namespace App\Adapters\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class TodoModel extends Model
{
    protected $table      = 'todos';
    protected $primaryKey = 'id';
    public    $incrementing = false;
    protected $keyType    = 'string';

    protected $fillable = ['id', 'title', 'completed'];

    protected $casts = [
        'completed' => 'boolean',
    ];
}
