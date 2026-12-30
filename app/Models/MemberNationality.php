<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberNationality extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['member_id', 'country'];
}
