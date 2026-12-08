<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model { protected $primaryKey='category_id'; protected $fillable=['category_name','description','status']; public function books(){return $this->hasMany(Book::class,'category_id','category_id');} }
