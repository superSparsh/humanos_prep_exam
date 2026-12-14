<?php

namespace App\Services;

use App\Models\AnswerLog;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\User;
use App\Support\Settings;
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
            // Client: hide exam duration — keep commented for later
            // 'expires_at' => now()->addMinutes($quiz->duration_minutes),
            'expires_at' => null,
            'platform' => $platform,
            'score_total' => count($questionIds),
            'question_order' => $questionIds,
            'invite_token' => $inviteToken,
        ]);
    }

    public function orderedQuestions(QuizAttempt $attempt): Collection
    {
        $order = $attempt->question_order;

        if (! is_array($order) || count($order) === 0) {
            $quiz = $attempt->quiz()->with('questions')->first();

            return $quiz->questions->values();
        }

        // Load by id so practice attempts can include questions outside the quiz pivot.
        $map = Question::query()->whereIn('id', $order)->get()->keyBy('id');

        return collect($order)
            ->map(fn ($id) => $map->get($id))
            ->filter()
            ->values();
    }

    /**
     * Practice session by CBME topic or anatomy region (no timer).
     *
     * @param  'cbme'|'region'  $mode
     */
    public function startPractice(User $user, string $mode, string $key, string $platform = 'web-practice'): QuizAttempt
    {
        $query = Question::query();

        if (Settings::get('release_channel', 'development') === 'production') {
            $query->whereIn('review_status', ['Approved', 'Approved with edits']);
        }

        if ($mode === 'cbme') {
            $query->where('topic_id', $key)->orderBy('cbme_order');
        } elseif ($mode === 'region') {
            $query->where('region_id', $key)->orderBy('region_order');
        } else {
            throw ValidationException::withMessages(['mode' => 'Unknown practice mode.']);
        }

        $questionIds = $query->pluck('id')->all();
        if ($questionIds === []) {
            throw ValidationException::withMessages(['practice' => 'No questions available for this selection.']);
        }

        $quiz = Quiz::query()->where('is_published', true)->orderBy('id')->first()
            ?? Quiz::query()->orderBy('id')->first();

        if (! $quiz) {
            throw ValidationException::withMessages(['practice' => 'No practice quiz container is configured.']);
        }

        $open = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->where('platform', $platform)
            ->latest('id')
            ->first();

        if ($open && $open->isOpen() && ($open->question_order ?? []) === $questionIds) {
            return $open;
        }

        if ($open && $open->isOpen()) {
            $this->finalize($open, expire: true);
        }

        return QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'status' => 'in_progress',
            'started_at' => now(),
            // Client: no exam duration for practice
            'expires_at' => null,
            'platform' => $platform,
            'score_total' => count($questionIds),
            'question_order' => $questionIds,
            'invite_token' => 'practice:'.$mode.':'.$key,
        ]);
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
            $order = $attempt->question_order;
            $total = is_array($order) && count($order) > 0
                ? count($order)
                : $quiz->questions->count();
            $correct = $attempt->answers()->where('is_correct', true)->count();
            $percent = $total > 0 ? round(($correct / $total) * 100, 2) : 0;

            $attempt->update([
                'status' => $expire ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'score_correct' => $correct,
                'score_total' => $total,
                'score_percent' => $percent,
                // Client: pass mark framing hidden in UI; value still stored for later
                'passed' => $percent >= $quiz->pass_mark,
            ]);

            return $attempt->fresh(['quiz', 'answers.question', 'user']);
        });
    }
}
