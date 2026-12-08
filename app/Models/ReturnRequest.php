<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReturnRequest extends Model { protected $primaryKey='return_id'; protected $fillable=['borrowing_id','request_date','condition_notes','late_fee','processed_by','processed_at','status']; protected $casts=['request_date'=>'datetime','processed_at'=>'datetime','late_fee'=>'decimal:2']; public function borrowing(){return $this->belongsTo(Borrowing::class,'borrowing_id','borrowing_id')->with(['book','user']);} }
