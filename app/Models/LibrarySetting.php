<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LibrarySetting extends Model { protected $table='library_settings'; protected $primaryKey='setting_id'; public $timestamps=false; protected $fillable=['setting_key','setting_value','updated_by','updated_at']; protected $casts=['updated_at'=>'datetime']; }
