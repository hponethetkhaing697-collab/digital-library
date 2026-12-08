<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void {
 if(!Schema::hasColumn('payments','account_holder_name')){Schema::table('payments',function(Blueprint $t){$t->string('account_holder_name',150)->nullable()->after('transaction_reference');});}
 if(!Schema::hasColumn('payments','rejection_reason')){Schema::table('payments',function(Blueprint $t){$t->text('rejection_reason')->nullable()->after('status');});}
 } public function down(): void {
 if(Schema::hasColumn('payments','account_holder_name')){Schema::table('payments',function(Blueprint $t){$t->dropColumn('account_holder_name');});}
 if(Schema::hasColumn('payments','rejection_reason')){Schema::table('payments',function(Blueprint $t){$t->dropColumn('rejection_reason');});}
 } };