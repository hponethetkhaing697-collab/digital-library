<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberSetting extends Model
{
    protected $primaryKey = 'member_setting_id';
    protected $fillable = ['user_id', 'setting_key', 'setting_value'];
    public $timestamps = true;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
