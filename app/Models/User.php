<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'name', 'email', 'password', 'nip',
        'no_hp', 'is_active', 'role_id',
    ];

    protected $hidden = ['password'];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function paket()
    {
        return $this->hasMany(PaketPengadaan::class, 'ppk_id', 'user_id');
    }
}