<?php

namespace Tests\Feature;

use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentExamResultReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_result_page_includes_question_review_and_3d_viewer(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $question = Question::query()->create([
            'question_id' => 'Q-RESULT-1',
            'version' => 1,
            'stem' => 'Identify the highlighted bone',
            'option_a' => 'Humerus',
            'option_b' => 'Radius',
            'option_c' => 'Ulna',
            'option_d' => 'Scapula',
            'correct_option' => 'A',
            'target_zid' => 'z0171_Humerus_right',
            'visible_zids' => 'z0171_Humerus_right',
            'camera_view' => 'ANT',
            'key_point' => 'Shaft of humerus',
            'review_status' => 'Approved',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => 'anatomy/z0171_Humerus_right.glb',
            'remote_url' => null,
            'file_size' => 2048,
            'version' => '20260304',
            'mime' => 'model/gltf-binary',
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Result Review Quiz',
            'description' => 'Has 3D',
            'duration_minutes' => 15,
            'pass_mark' => 50,
            'allow_retakes' => true,
            'max_attempts' => 3,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);
        $quiz->questions()->sync([$question->id => ['sort_order' => 10]]);

        $attempt = QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'status' => 'submitted',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
            'expires_at' => now()->subMinutes(10),
            'platform' => 'web',
            'score_total' => 1,
            'score_correct' => 0,
            'score_percent' => 0,
            'passed' => false,
            'question_order' => [$question->id],
        ]);

        QuizAttemptAnswer::query()->create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'selected_option' => 'B',
            'is_correct' => false,
        ]);

        $response = $this->actingAs($student)
            ->get(route('student.exams.result', $attempt));

        $response->assertOk();
        $response->assertSee('Identify the highlighted bone', false);
        $response->assertSee('Your answer', false);
        $response->assertSee('Correct', false);
        $response->assertSee('Key point:', false);
        $response->assertSee('Shaft of humerus', false);
        $response->assertSee('<model-viewer', false);
        $response->assertSee('class="anatomy-viewer anatomy-viewer--md"', false);
        $response->assertSee('/api/assets/', false);
        $response->assertDontSee('z0171_Humerus_right', false);
    }

    public function test_student_cannot_view_another_students_result(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $other = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $quiz = Quiz::query()->create([
            'title' => 'Private Result Quiz',
            'duration_minutes' => 10,
            'pass_mark' => 50,
            'allow_retakes' => true,
            'max_attempts' => 3,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        $attempt = QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $owner->id,
            'status' => 'submitted',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
            'expires_at' => now()->subMinutes(10),
            'platform' => 'web',
            'score_total' => 0,
            'score_correct' => 0,
            'score_percent' => 0,
            'passed' => false,
            'question_order' => [],
        ]);

        $this->actingAs($other)
            ->get(route('student.exams.result', $attempt))
            ->assertForbidden();
    }
}
