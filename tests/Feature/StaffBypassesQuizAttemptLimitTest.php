<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffBypassesQuizAttemptLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_start_quiz_after_reaching_max_attempts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $quiz = $this->makeLimitedQuiz($admin);

        for ($i = 0; $i < 2; $i++) {
            QuizAttempt::query()->create([
                'quiz_id' => $quiz->id,
                'user_id' => $admin->id,
                'status' => 'submitted',
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'expires_at' => now()->subMinutes(30),
                'platform' => 'web',
                'score_total' => 1,
                'score_correct' => 1,
                'score_percent' => 100,
                'passed' => true,
                'question_order' => [$quiz->questions()->first()->id],
            ]);
        }

        $this->actingAs($admin)
            ->post(route('student.exams.start', $quiz))
            ->assertRedirect();

        $this->assertDatabaseCount('quiz_attempts', 3);
    }

    public function test_student_cannot_exceed_max_attempts(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $quiz = $this->makeLimitedQuiz($admin);

        for ($i = 0; $i < 2; $i++) {
            QuizAttempt::query()->create([
                'quiz_id' => $quiz->id,
                'user_id' => $student->id,
                'status' => 'submitted',
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'expires_at' => now()->subMinutes(30),
                'platform' => 'web',
                'score_total' => 1,
                'score_correct' => 0,
                'score_percent' => 0,
                'passed' => false,
                'question_order' => [$quiz->questions()->first()->id],
            ]);
        }

        $this->actingAs($student)
            ->from(route('student.exams.index'))
            ->post(route('student.exams.start', $quiz))
            ->assertRedirect(route('student.exams.index'))
            ->assertSessionHasErrors('quiz');
    }

    private function makeLimitedQuiz(User $creator): Quiz
    {
        $question = Question::query()->create([
            'question_id' => 'Q-LIMIT-1',
            'version' => 1,
            'stem' => 'Identify the bone',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_option' => 'A',
            'target_zid' => 'z0171_Humerus_right',
            'review_status' => 'Approved',
            'created_by' => $creator->id,
            'updated_by' => $creator->id,
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Limited Attempts Quiz',
            'duration_minutes' => 10,
            'pass_mark' => 50,
            'allow_retakes' => true,
            'max_attempts' => 2,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $creator->id,
        ]);

        $quiz->questions()->sync([$question->id => ['sort_order' => 10]]);

        return $quiz;
    }
}
