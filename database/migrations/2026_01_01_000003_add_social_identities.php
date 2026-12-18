<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn (Blueprint $t)=>$t->unsignedInteger('auth_session_version')->default(0));
        Schema::create('social_identities', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('provider',32); $t->string('provider_id'); $t->timestamps(); $t->unique(['provider','provider_id']); $t->unique(['user_id','provider']); });
    }
    public function down(): void { Schema::dropIfExists('social_identities'); Schema::table('users',fn (Blueprint $t)=>$t->dropColumn('auth_session_version')); }
};
