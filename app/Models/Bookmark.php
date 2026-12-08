<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Bookmark extends Model { protected $primaryKey='bookmark_id'; protected $fillable=['user_id','book_id','page_number','chapter_index','progress_percentage','content_type']; protected $casts=['progress_percentage'=>'decimal:2']; public function user(){return $this->belongsTo(User::class);} public function book(){return $this->belongsTo(Book::class,'book_id','book_id');} }
