<?php

namespace App\Services;

use App\Models\AnswerLog;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizAttemptService
{
    public function start(Quiz $quiz, User $user, string $platform = 'web', ?string $inviteToken = null): QuizAttempt
    {
        if (! $quiz->isAvailable() && ! $user->canManageContent()) {
            throw ValidationException::withMessages(['quiz' => 'This quiz is not available.']);
        }

        $open = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if ($open && $open->isOpen()) {
            return $open;
        }

        if ($open && ! $open->isOpen()) {
            $this->finalize($open, expire: true);
        }

        // Staff + demo student: no attempt caps. Other students follow quiz limits.
        $unlimitedDemo = $user->email === 'student@humanos.test'
            || $user->student_code === 'MBBS-2026-001';

        if (! $user->canManageContent() && ! $unlimitedDemo) {
            $completedCount = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->whereIn('status', ['submitted', 'expired'])
                ->count();

            if (! $quiz->allow_retakes && $completedCount > 0) {
                throw ValidationException::withMessages(['quiz' => 'Retakes are not allowed for this quiz.']);
            }

            if ($quiz->max_attempts !== null && $completedCount >= $quiz->max_attempts) {
                throw ValidationException::withMessages(['quiz' => 'Maximum attempts reached.']);
            }
        }

        $questionIds = $quiz->questions()->orderByPivot('sort_order')->pluck('questions.id')->all();
        if ($quiz->shuffle_questions) {
            $questionIds = collect($questionIds)->shuffle()->values()->all();
        }

        return QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => now()->addMinutes($quiz->duration_minutes),
            'platform' => $platform,
            'score_total' => count($questionIds),
            'question_order' => $questionIds,
            'invite_token' => $inviteToken,
        ]);
    }

    public function orderedQuestions(QuizAttempt $attempt): Collection
    {
        $quiz = $attempt->quiz()->with('questions')->first();
        $map = $quiz->questions->keyBy('id');
        $order = $attempt->question_order;

        if (! is_array($order) || count($order) === 0) {
            return $quiz->questions->values();
        }

        return collect($order)
            ->map(fn ($id) => $map->get($id))
            ->filter()
            ->values();
    }

    public function saveAnswer(
        QuizAttempt $attempt,
        Question $question,
        mixed $selected = '__keep__',
        ?int $timeTaken = null,
        ?bool $markedForReview = null,
        bool $logAttempt = true,
    ): QuizAttemptAnswer {
        if (! $attempt->isOpen()) {
            throw ValidationException::withMessages(['attempt' => 'This attempt is closed.']);
        }

        $existing = QuizAttemptAnswer::query()
            ->where('quiz_attempt_id', $attempt->id)
            ->where('question_id', $question->id)
            ->first();

        if ($selected === '__keep__') {
            $selectedOption = $existing?->selected_option;
        } elseif ($selected === null || $selected === '') {
            $selectedOption = null;
        } else {
            $selectedOption = strtoupper((string) $selected);
        }

        $isCorrect = $selectedOption !== null && $selectedOption === strtoupper($question->correct_option);

        $payload = [
            'selected_option' => $selectedOption,
            'is_correct' => (bool) $isCorrect,
            'question_version' => $question->version,
        ];

        if ($timeTaken !== null) {
            $payload['time_taken_seconds'] = $timeTaken;
        }

        if ($markedForReview !== null) {
            $payload['marked_for_review'] = $markedForReview;
        }

        $answer = QuizAttemptAnswer::query()->updateOrCreate(
            [
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            $payload
        );

        if ($logAttempt && $selected !== '__keep__' && $selectedOption !== null && ($existing?->selected_option !== $selectedOption)) {
            AnswerLog::query()->create([
                'user_id' => $attempt->user_id,
                'question_id' => $question->question_id,
                'question_version' => $question->version,
                'selected_option' => $selectedOption,
                'is_correct' => (bool) $isCorrect,
                'time_taken_seconds' => $timeTaken,
                'platform' => $attempt->platform,
                'answered_at' => now(),
                'quiz_attempt_id' => $attempt->id,
            ]);
        }

        return $answer;
    }

    public function submit(QuizAttempt $attempt): QuizAttempt
    {
        return $this->finalize($attempt, expire: false);
    }

    public function finalize(QuizAttempt $attempt, bool $expire = false): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $expire) {
            $attempt->refresh();

            if (in_array($attempt->status, ['submitted', 'expired'], true)) {
                return $attempt;
            }

            $quiz = $attempt->quiz()->with('questions')->first();
            $total = $quiz->questions->count();
            $correct = $attempt->answers()->where('is_correct', true)->count();
            $percent = $total > 0 ? round(($correct / $total) * 100, 2) : 0;

            $attempt->update([
                'status' => $expire ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'score_correct' => $correct,
                'score_total' => $total,
                'score_percent' => $percent,
                'passed' => $percent >= $quiz->pass_mark,
            ]);

            return $attempt->fresh(['quiz', 'answers.question', 'user']);
        });
    }
}
