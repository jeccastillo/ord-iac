<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// manuscripts.pages, published_at and issue_id already exist (portal tables migration).
return new class extends Migration {
    public function up(): void { Schema::table('manuscripts', function (Blueprint $t) { $t->foreignId('language_editor_id')->nullable()->constrained('users')->nullOnDelete(); $t->json('publication_checklist')->nullable(); }); }
    public function down(): void { Schema::table('manuscripts', function (Blueprint $t) { $t->dropConstrainedForeignId('language_editor_id'); $t->dropColumn('publication_checklist'); }); }
};
