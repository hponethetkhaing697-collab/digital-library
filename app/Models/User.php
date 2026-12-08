<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $fillable = ['full_name','name','email','password','phone','role','status'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed']; }
    public function getNameAttribute($value) { return $value ?: $this->full_name; }
    public function borrowings(){ return $this->hasMany(Borrowing::class); }
    public function reviews(){ return $this->hasMany(Review::class); }
    public function libraryNotifications(){ return $this->hasMany(LibraryNotification::class); }
}
