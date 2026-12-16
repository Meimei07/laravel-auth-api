<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    use HasUuids;
    
    protected $fillable = [
        'email',
        'otp_hash',
        'verified_at',
        'expires_at',
    ];
}
