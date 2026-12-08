<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Author extends Model { protected $primaryKey='author_id'; protected $fillable=['author_name','biography','status']; public function books(){return $this->belongsToMany(Book::class,'book_authors','author_id','book_id');} }
