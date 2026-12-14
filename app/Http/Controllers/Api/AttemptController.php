<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnswerLog;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    public function __construct(private QuizAttemptService $attempts) {}

    public function start(Request $request, Quiz $quiz)
    {
        $attempt = $this->attempts->start($quiz, $request->user(), 'mobile');

        return response()->json([
            'data' => [
                'id' => $attempt->id,
                'quiz_id' => $attempt->quiz_id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at,
                'expires_at' => $attempt->expires_at,
                // Practice: no countdown. Keep remaining_seconds for older clients.
                'remaining_seconds' => $attempt->expires_at
                    ? max(0, $attempt->expires_at->getTimestamp() - now()->getTimestamp())
                    : null,
                'quiz' => $attempt->load('quiz')->quiz,
            ],
        ]);
    }

    public function startPracticeCbme(Request $request, string $topicId)
    {
        $attempt = $this->attempts->startPractice($request->user(), 'cbme', $topicId, 'mobile-practice');

        return response()->json([
            'data' => [
                'id' => $attempt->id,
                'quiz_id' => $attempt->quiz_id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at,
                'expires_at' => $attempt->expires_at,
                'remaining_seconds' => null,
                'quiz' => $attempt->load('quiz')->quiz,
            ],
        ]);
    }

    public function startPracticeRegion(Request $request, string $regionId)
    {
        $attempt = $this->attempts->startPractice($request->user(), 'region', $regionId, 'mobile-practice');

        return response()->json([
            'data' => [
                'id' => $attempt->id,
                'quiz_id' => $attempt->quiz_id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at,
                'expires_at' => $attempt->expires_at,
                'remaining_seconds' => null,
                'quiz' => $attempt->load('quiz')->quiz,
            ],
        ]);
    }

    public function answer(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'selected_option' => ['nullable', 'in:A,B,C,D'],
            'marked_for_review' => ['nullable', 'boolean'],
            'time_taken_seconds' => ['nullable', 'integer', 'min:0'],
            'clear_answer' => ['nullable', 'boolean'],
        ]);

        $question = Question::query()->findOrFail($data['question_id']);
        $order = $attempt->question_order ?? [];
        abort_unless(
            in_array($question->id, $order, true)
            || $attempt->quiz->questions()->where('questions.id', $question->id)->exists(),
            422
        );

        $selected = '__keep__';
        if ($request->boolean('clear_answer')) {
            $selected = null;
        } elseif ($request->exists('selected_option')) {
            $selected = $data['selected_option'] ?? null;
        }

        $answer = $this->attempts->saveAnswer(
            $attempt,
            $question,
            $selected,
            $data['time_taken_seconds'] ?? null,
            $request->exists('marked_for_review') ? (bool) $data['marked_for_review'] : null,
        );

        $selected = $answer->selected_option ? strtoupper((string) $answer->selected_option) : null;
        $correct = strtoupper((string) $question->correct_option);

        return response()->json([
            'data' => [
                'question_id' => $answer->question_id,
                'selected_option' => $answer->selected_option,
                'marked_for_review' => (bool) $answer->marked_for_review,
                'time_taken_seconds' => $answer->time_taken_seconds,
                'answered' => filled($answer->selected_option),
                // Point 2: immediate feedback after answering
                'is_correct' => $selected !== null ? $selected === $correct : null,
                'correct_option' => $correct,
                'rationale' => $selected ? $question->rationaleFor($selected) : null,
                'correct_rationale' => ($selected && $selected !== $correct) ? $question->rationaleFor($correct) : null,
                'key_point' => $question->key_point,
            ],
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
        $attempt = $this->attempts->submit($attempt);

        return response()->json([
            'data' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'score_correct' => $attempt->score_correct,
                'score_total' => $attempt->score_total,
                'score_percent' => $attempt->score_percent,
                'passed' => $attempt->passed,
                'submitted_at' => $attempt->submitted_at,
            ],
        ]);
    }

    public function syncLogs(Request $request)
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:500'],
            'answers.*.question_id' => ['required', 'string'],
            'answers.*.question_version' => ['nullable', 'integer'],
            'answers.*.selected_option' => ['nullable', 'in:A,B,C,D'],
            'answers.*.is_correct' => ['required', 'boolean'],
            'answers.*.time_taken_seconds' => ['nullable', 'integer', 'min:0'],
            'answers.*.answered_at' => ['required', 'date'],
            'answers.*.platform' => ['nullable', 'string', 'max:32'],
            'answers.*.client_id' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $inserted = 0;

        foreach ($data['answers'] as $row) {
            // Best-effort dedupe by user + question + timestamp second.
            $exists = AnswerLog::query()
                ->where('user_id', $user->id)
                ->where('question_id', $row['question_id'])
                ->where('answered_at', $row['answered_at'])
                ->where('selected_option', $row['selected_option'] ?? null)
                ->exists();

            if ($exists) {
                continue;
            }

            AnswerLog::query()->create([
                'user_id' => $user->id,
                'question_id' => $row['question_id'],
                'question_version' => $row['question_version'] ?? null,
                'selected_option' => $row['selected_option'] ?? null,
                'is_correct' => $row['is_correct'],
                'time_taken_seconds' => $row['time_taken_seconds'] ?? null,
                'platform' => $row['platform'] ?? 'mobile',
                'answered_at' => $row['answered_at'],
            ]);
            $inserted++;
        }

        return response()->json(['inserted' => $inserted]);
    }
}
