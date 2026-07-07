<?php

namespace App\Models\DanielCore;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    //
    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('danielCore.tables.groups');
    }    

    public function users()
    {
        return $this->belongsToMany(
            Usuario::class,
            config('danielCore.tables.user_group'),
            'fk_group',
            'fk_user'
        );
    }
}
