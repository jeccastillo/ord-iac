<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('decisions',fn (Blueprint $table)=>$table->date('revision_due_at')->nullable()); }
    public function down(): void { Schema::table('decisions',fn (Blueprint $table)=>$table->dropColumn('revision_due_at')); }
};
