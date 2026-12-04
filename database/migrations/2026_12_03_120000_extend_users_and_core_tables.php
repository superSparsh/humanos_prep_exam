<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->after('email'); // admin|professor|student
            $table->string('student_code')->nullable()->unique()->after('role');
            $table->string('phone')->nullable()->after('student_code');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string|integer|boolean|json
            $table->string('label');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('region_id')->unique();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('topic_id')->unique();
            $table->string('name');
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('question_id')->unique();
            $table->unsignedInteger('version')->default(1);
            $table->string('topic_id')->nullable()->index();
            $table->string('an_topic')->nullable();
            $table->string('region_id')->nullable()->index();
            $table->string('region_display')->nullable();
            $table->string('region_asset')->nullable();
            $table->unsignedInteger('cbme_order')->nullable();
            $table->unsignedInteger('region_order')->nullable();
            $table->string('category')->nullable();
            $table->string('question_type')->nullable();
            $table->string('difficulty')->nullable();
            $table->string('cognitive_level')->nullable();
            $table->string('platform')->default('VR + Mobile');
            $table->string('language')->default('English');
            $table->text('stem');
            $table->text('stem_vr')->nullable();
            $table->text('stem_mobile')->nullable();
            $table->string('option_a');
            $table->string('option_b');
            $table->string('option_c');
            $table->string('option_d');
            $table->boolean('shuffle_options')->default(true);
            $table->string('correct_option', 1);
            $table->text('rationale_a')->nullable();
            $table->text('rationale_b')->nullable();
            $table->text('rationale_c')->nullable();
            $table->text('rationale_d')->nullable();
            $table->text('key_point')->nullable();
            $table->string('target_zid')->nullable();
            $table->text('visible_zids')->nullable();
            $table->boolean('hide_all_other_structures')->default(true);
            $table->string('highlight_style')->default('DEFAULT');
            $table->string('camera_view')->nullable();
            $table->string('model_orientation')->default('ANATOMICAL');
            $table->boolean('allow_rotate')->default(true);
            $table->text('viva_followup')->nullable();
            $table->text('viva_answer')->nullable();
            $table->text('related_zids')->nullable();
            $table->text('sources')->nullable();
            $table->string('tracks')->nullable();
            $table->string('competency')->nullable();
            $table->string('sub_competency')->nullable();
            $table->string('review_status')->default('Pending');
            $table->text('reviewer_comments')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes')->default(30);
            $table->unsignedInteger('pass_mark')->default(50); // percent
            $table->boolean('allow_retakes')->default(true);
            $table->unsignedInteger('max_attempts')->nullable();
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('quiz_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['quiz_id', 'question_id']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('in_progress'); // in_progress|submitted|expired
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('score_correct')->default(0);
            $table->unsignedInteger('score_total')->default(0);
            $table->decimal('score_percent', 5, 2)->default(0);
            $table->boolean('passed')->default(false);
            $table->string('platform')->default('web');
            $table->timestamps();
        });

        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('selected_option', 1)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('time_taken_seconds')->nullable();
            $table->unsignedInteger('question_version')->nullable();
            $table->timestamps();
            $table->unique(['quiz_attempt_id', 'question_id']);
        });

        Schema::create('anatomy_assets', function (Blueprint $table) {
            $table->id();
            $table->string('zid')->unique();
            $table->string('filename');
            $table->string('path');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('version')->default('1');
            $table->string('mime')->default('model/gltf-binary');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('answer_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('question_id');
            $table->unsignedInteger('question_version')->nullable();
            $table->string('selected_option', 1)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('time_taken_seconds')->nullable();
            $table->string('platform')->default('web');
            $table->timestamp('answered_at');
            $table->foreignId('quiz_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_logs');
        Schema::dropIfExists('anatomy_assets');
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_question');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('system_settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'student_code', 'phone', 'is_active', 'last_login_at']);
        });
    }
};
