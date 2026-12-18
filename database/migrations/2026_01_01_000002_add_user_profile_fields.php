<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('users', function (Blueprint $table) { $table->string('affiliation')->nullable(); $table->timestamp('last_login_at')->nullable(); $table->string('status')->default('active'); }); }
    public function down(): void { Schema::table('users', fn (Blueprint $table)=>$table->dropColumn(['affiliation','last_login_at','status'])); }
};
