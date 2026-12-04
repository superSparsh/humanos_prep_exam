<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->json('question_order')->nullable()->after('platform');
            $table->string('invite_token')->nullable()->after('question_order');
        });

        Schema::table('quiz_attempt_answers', function (Blueprint $table) {
            $table->boolean('marked_for_review')->default(false)->after('question_version');
        });

        Schema::create('exam_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('label')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('quiz_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_invites');

        Schema::table('quiz_attempt_answers', function (Blueprint $table) {
            $table->dropColumn('marked_for_review');
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['question_order', 'invite_token']);
        });
    }
};
