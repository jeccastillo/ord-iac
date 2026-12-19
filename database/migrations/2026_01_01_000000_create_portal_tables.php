<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) { $t->string('backup_email')->nullable(); $t->string('orcid')->nullable(); $t->text('track_record')->nullable(); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('slug')->unique(); $t->string('name'); $t->timestamps(); });
        Schema::create('role_user', function (Blueprint $t) { $t->foreignId('role_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->primary(['role_id','user_id']); });
        Schema::create('expertise_tags', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->timestamps(); });
        Schema::create('expertise_tag_user', function (Blueprint $t) { $t->foreignId('expertise_tag_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->primary(['expertise_tag_id','user_id']); });
        Schema::create('conflicts_of_interest', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->text('declaration'); $t->timestamps(); });
        Schema::create('volumes', function (Blueprint $t) { $t->id(); $t->unsignedInteger('number')->unique(); $t->unsignedInteger('year'); $t->timestamps(); });
        Schema::create('issues', function (Blueprint $t) { $t->id(); $t->foreignId('volume_id')->constrained(); $t->unsignedInteger('number'); $t->unsignedInteger('year'); $t->timestamps(); $t->unique(['volume_id','number']); });
        Schema::create('manuscripts', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('issue_id')->nullable()->constrained(); $t->string('title'); $t->text('abstract'); $t->json('keywords'); $t->string('subject_area'); $t->string('status')->default('draft'); $t->string('doi')->nullable(); $t->string('pages')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->timestamp('published_at')->nullable(); $t->timestamps(); });
        Schema::create('manuscript_authors', function (Blueprint $t) { $t->id(); $t->foreignId('manuscript_id')->constrained()->cascadeOnDelete(); $t->string('name'); $t->string('email')->nullable(); $t->unsignedInteger('position')->default(0); $t->timestamps(); });
        Schema::create('files', function (Blueprint $t) { $t->id(); $t->string('submission_type'); $t->unsignedBigInteger('submission_id'); $t->foreignId('uploaded_by')->constrained('users'); $t->string('kind'); $t->unsignedInteger('version'); $t->string('path'); $t->string('original_name'); $t->string('mime_type'); $t->timestamps(); $t->index(['submission_type','submission_id']); $t->unique(['submission_type','submission_id','kind','version']); });
        Schema::create('comments', function (Blueprint $t) { $t->id(); $t->string('submission_type'); $t->unsignedBigInteger('submission_id'); $t->foreignId('user_id')->constrained(); $t->string('visibility'); $t->text('body'); $t->timestamps(); $t->index(['submission_type','submission_id']); });
        Schema::create('review_assignments', function (Blueprint $t) { $t->id(); $t->string('submission_type'); $t->unsignedBigInteger('submission_id'); $t->foreignId('reviewer_id')->constrained('users'); $t->timestamp('due_at')->nullable(); $t->timestamp('accepted_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->unique(['submission_type','submission_id','reviewer_id'], 'review_assign_subm_reviewer_unique'); });
        Schema::create('reviews', function (Blueprint $t) { $t->id(); $t->foreignId('review_assignment_id')->unique()->constrained()->cascadeOnDelete(); $t->json('scores'); $t->text('comments_to_authors'); $t->text('comments_confidential')->nullable(); $t->string('recommendation'); $t->timestamps(); });
        Schema::create('decisions', function (Blueprint $t) { $t->id(); $t->string('submission_type'); $t->unsignedBigInteger('submission_id'); $t->foreignId('user_id')->constrained(); $t->string('decision'); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['submission_type','submission_id']); });
        Schema::create('status_history', function (Blueprint $t) { $t->id(); $t->string('submission_type'); $t->unsignedBigInteger('submission_id'); $t->foreignId('user_id')->nullable()->constrained(); $t->string('from_status')->nullable(); $t->string('to_status'); $t->timestamps(); $t->index(['submission_type','submission_id']); });
        Schema::create('notifications', function (Blueprint $t) { $t->uuid('id')->primary(); $t->string('type'); $t->morphs('notifiable'); $t->text('data'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
        Schema::create('email_templates', function (Blueprint $t) { $t->id(); $t->string('key')->unique(); $t->string('subject'); $t->text('body'); $t->timestamps(); });
        Schema::create('activity_logs', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->nullable()->constrained(); $t->nullableMorphs('submission'); $t->string('action'); $t->json('properties')->nullable(); $t->timestamps(); });
        Schema::create('cms_pages', function (Blueprint $t) { $t->id(); $t->string('title'); $t->string('slug')->unique(); $t->longText('body'); $t->timestamps(); });
        Schema::create('news', function (Blueprint $t) { $t->id(); $t->string('title'); $t->text('excerpt'); $t->longText('body'); $t->timestamp('published_at')->nullable(); $t->timestamps(); });
    }
    public function down(): void
    {
        foreach (['news','cms_pages','activity_logs','email_templates','notifications','status_history','decisions','reviews','review_assignments','comments','files','manuscript_authors','manuscripts','issues','volumes','conflicts_of_interest','expertise_tag_user','expertise_tags','role_user','roles'] as $table) Schema::dropIfExists($table);
        Schema::table('users', function (Blueprint $t) { $t->dropColumn(['backup_email','orcid','track_record']); });
    }
};
