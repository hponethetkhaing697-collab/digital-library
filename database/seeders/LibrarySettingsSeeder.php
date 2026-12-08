<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder; use App\Models\LibrarySetting;
class LibrarySettingsSeeder extends Seeder { public function run(): void { $settings=['default_borrowing_fee'=>'2000','currency'=>'MMK','borrowing_period_days'=>'14','maximum_active_loans'=>'3','late_fee_per_day'=>'500','grace_period_days'=>'0','payment_provider'=>'KBZPay','payment_account_name'=>'Digital Library','payment_account_number'=>'','require_receipt_upload'=>'1','auto_activate_borrowing'=>'0']; foreach($settings as $key=>$value)LibrarySetting::updateOrCreate(['setting_key'=>$key],['setting_value'=>$value]); } }
