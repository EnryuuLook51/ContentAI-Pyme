<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationChannel extends Model
{
    protected $fillable = ['code', 'name', 'max_length_chars', 'formatting_guidelines'];
}
