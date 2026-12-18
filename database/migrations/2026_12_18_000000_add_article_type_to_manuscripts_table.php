<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('manuscripts',function (Blueprint $t) { $t->string('article_type',50)->nullable(); $t->string('title')->nullable()->change(); $t->text('abstract')->nullable()->change(); $t->json('keywords')->nullable()->change(); $t->string('subject_area')->nullable()->change(); }); }
    public function down(): void {
        \Illuminate\Support\Facades\DB::table('manuscripts')->whereNull('title')->update(['title'=>'']);
        \Illuminate\Support\Facades\DB::table('manuscripts')->whereNull('abstract')->update(['abstract'=>'']);
        \Illuminate\Support\Facades\DB::table('manuscripts')->whereNull('keywords')->update(['keywords'=>'[]']);
        \Illuminate\Support\Facades\DB::table('manuscripts')->whereNull('subject_area')->update(['subject_area'=>'']);
        Schema::table('manuscripts',function (Blueprint $t) { $t->dropColumn('article_type'); $t->string('title')->nullable(false)->change(); $t->text('abstract')->nullable(false)->change(); $t->json('keywords')->nullable(false)->change(); $t->string('subject_area')->nullable(false)->change(); });
    }
};
