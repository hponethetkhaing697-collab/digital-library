<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LibraryNotification extends Model { protected $table='notifications'; protected $primaryKey='notification_id'; public $timestamps=false; protected $fillable=['user_id','title','message','is_read','created_at']; protected $casts=['is_read'=>'boolean','created_at'=>'datetime']; public function user(){return $this->belongsTo(User::class);} }
