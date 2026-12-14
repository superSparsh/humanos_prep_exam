<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Region;
use App\Models\Topic;
use App\Services\AnatomyAssetService;
use App\Services\QuizAttemptService;
use App\Support\Settings;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        private QuizAttemptService $attempts,
        private AnatomyAssetService $anatomyAssets,
    ) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();

        $quizzes = Quiz::query()
            ->where('is_published', true)
            ->withCount('questions')
            ->latest()
            ->take(20)
            ->get()
            ->filter(fn (Quiz $quiz) => $quiz->isAvailable())
            ->values()
            ->map(fn (Quiz $quiz) => $this->quizPayload($quiz));

        $attempts = QuizAttempt::query()
            ->with('quiz')
            ->where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (QuizAttempt $attempt) => $this->attemptSummary($attempt));

        $completed = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['submitted', 'expired'])
            ->get(['score_correct', 'score_total', 'passed']);

        $totalQuestions = (int) $completed->sum('score_total');
        $totalCorrect = (int) $completed->sum('score_correct');

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'student_code' => $user->student_code,
            ],
            'quizzes' => $quizzes,
            'recent_attempts' => $attempts,
            'stats' => [
                'attempts' => $completed->count(),
                'passed' => $completed->where('passed', true)->count(),
                'accuracy_percent' => $totalQuestions > 0
                    ? round(($totalCorrect / $totalQuestions) * 100, 1)
                    : 0,
            ],
            'highlight_colour' => Settings::get('highlight_colour', '#E85D04'),
            'content_version' => Settings::get('content_version', '1.0'),
        ]);
    }

    public function history(Request $request)
    {
        $attempts = QuizAttempt::query()
            ->with('quiz')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => collect($attempts->items())->map(fn (QuizAttempt $a) => $this->attemptSummary($a))->values(),
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function showAttempt(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if (! $attempt->isOpen()) {
            if ($attempt->status === 'in_progress') {
                $attempt = $this->attempts->finalize($attempt, expire: true);
            }

            return response()->json([
                'data' => $this->attemptSummary($attempt),
                'closed' => true,
                'result_url' => true,
            ], 409);
        }

        if (empty($attempt->question_order)) {
            $orderedIds = $attempt->quiz->questions()->orderByPivot('sort_order')->pluck('questions.id')->all();
            $attempt->update(['question_order' => $orderedIds]);
        }

        $questions = $this->attempts->orderedQuestions($attempt);
        $answers = $attempt->answers()->get()->keyBy('question_id');

        $packZids = $questions
            ->flatMap(fn ($q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'data' => [
                'attempt' => $this->attemptDetail($attempt),
                'quiz' => $this->quizPayloadForAttempt($attempt),
                'questions' => $questions->map(fn ($q) => $this->questionPayload($q))->values(),
                'answers' => $answers->map(function ($a) use ($questions) {
                    $question = $questions->firstWhere('id', $a->question_id);
                    $selected = $a->selected_option ? strtoupper((string) $a->selected_option) : null;
                    $correct = $question ? strtoupper((string) $question->correct_option) : null;

                    return [
                        'question_id' => $a->question_id,
                        'selected_option' => $a->selected_option,
                        'marked_for_review' => (bool) $a->marked_for_review,
                        'time_taken_seconds' => $a->time_taken_seconds,
                        'is_correct' => ($selected !== null && $correct !== null) ? $selected === $correct : null,
                        'correct_option' => $selected !== null ? $correct : null,
                        'rationale' => ($selected && $question) ? $question->rationaleFor($selected) : null,
                        'correct_rationale' => ($selected && $correct && $selected !== $correct && $question)
                            ? $question->rationaleFor($correct)
                            : null,
                        'key_point' => $selected ? $question?->key_point : null,
                    ];
                })->values(),
                'pack_manifest' => $this->anatomyAssets->buildPackManifest($packZids),
                'highlight_colour' => Settings::get('highlight_colour', '#E85D04'),
            ],
        ]);
    }

    public function result(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->status === 'in_progress') {
            $attempt = $this->attempts->finalize($attempt, expire: true);
        }

        $attempt->load(['quiz', 'answers.question']);

        $orderedQuestions = $this->attempts->orderedQuestions($attempt);
        $answerRows = $attempt->answers->keyBy('question_id');

        $packZids = $orderedQuestions
            ->flatMap(fn ($q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'data' => [
                'attempt' => $this->attemptSummary($attempt),
                'pack_manifest' => $this->anatomyAssets->buildPackManifest($packZids),
                'answers' => $orderedQuestions->values()->map(function ($q, $index) use ($answerRows) {
                    $answer = $answerRows->get($q->id);
                    $options = $q->optionsMap();

                    return [
                        'number' => $index + 1,
                        'question_id' => $q->question_id,
                        'db_id' => $q->id,
                        'stem' => $q->stem_mobile ?: $q->stem,
                        'options' => $options,
                        'selected_option' => $answer?->selected_option,
                        'correct_option' => $q->correct_option,
                        'is_correct' => (bool) ($answer?->is_correct),
                        'option_text' => $answer?->selected_option
                            ? ($options[$answer->selected_option] ?? null)
                            : null,
                        'correct_text' => $options[$q->correct_option] ?? null,
                        'rationale' => $q->rationaleFor($answer?->selected_option ?: $q->correct_option),
                        'key_point' => $q->key_point,
                        'target_zid' => $q->target_zid,
                        'camera_view' => $q->camera_view,
                        'allow_rotate' => (bool) $q->allow_rotate,
                        'time_taken_seconds' => $answer?->time_taken_seconds,
                    ];
                })->values(),
            ],
        ]);
    }

    private function quizPayloadForAttempt(QuizAttempt $attempt): array
    {
        $quiz = $attempt->quiz()->withCount('questions')->first();
        $payload = $this->quizPayload($quiz);
        $title = $this->practiceTitle($attempt);
        if ($title !== null) {
            $payload['title'] = $title;
            $order = $attempt->question_order;
            if (is_array($order) && count($order) > 0) {
                $payload['questions_count'] = count($order);
            }
        }

        return $payload;
    }

    private function practiceTitle(QuizAttempt $attempt): ?string
    {
        $platform = (string) $attempt->platform;
        $token = (string) ($attempt->invite_token ?? '');
        $isPractice = str_contains($platform, 'practice') || str_starts_with($token, 'practice:');
        if (! $isPractice) {
            return null;
        }

        if (str_starts_with($token, 'practice:')) {
            $parts = explode(':', $token, 3);
            $mode = $parts[1] ?? '';
            $key = $parts[2] ?? '';
            if ($mode === 'cbme' && $key !== '') {
                return Topic::query()->where('topic_id', $key)->value('name') ?: $key;
            }
            if ($mode === 'region' && $key !== '') {
                return Region::query()->where('region_id', $key)->value('name') ?: $key;
            }
        }

        $firstId = is_array($attempt->question_order) ? ($attempt->question_order[0] ?? null) : null;
        if (! $firstId) {
            return null;
        }
        $question = Question::query()->find($firstId);
        if (! $question) {
            return null;
        }
        if ($question->topic_id) {
            return Topic::query()->where('topic_id', $question->topic_id)->value('name')
                ?: (string) $question->topic_id;
        }
        if ($question->region_id) {
            return Region::query()->where('region_id', $question->region_id)->value('name')
                ?: (string) $question->region_id;
        }

        return null;
    }

    private function quizPayload(Quiz $quiz): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'duration_minutes' => $quiz->duration_minutes,
            'pass_mark' => $quiz->pass_mark,
            'allow_retakes' => $quiz->allow_retakes,
            'max_attempts' => $quiz->max_attempts,
            'questions_count' => $quiz->questions_count ?? $quiz->questions()->count(),
            'starts_at' => $quiz->starts_at,
            'ends_at' => $quiz->ends_at,
        ];
    }

    private function attemptSummary(QuizAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'quiz_title' => $this->practiceTitle($attempt) ?? $attempt->quiz?->title,
            'status' => $attempt->status,
            'status_label' => $attempt->statusLabel(),
            'started_at' => $attempt->started_at,
            'expires_at' => $attempt->expires_at,
            'submitted_at' => $attempt->submitted_at,
            'score_correct' => $attempt->score_correct,
            'score_total' => $attempt->score_total,
            'score_percent' => $attempt->score_percent,
            'passed' => $attempt->passed,
            'platform' => $attempt->platform,
            'is_open' => $attempt->isOpen(),
        ];
    }

    private function attemptDetail(QuizAttempt $attempt): array
    {
        return array_merge($this->attemptSummary($attempt), [
            'question_order' => $attempt->question_order,
            'remaining_seconds' => $attempt->expires_at
                ? max(0, $attempt->expires_at->getTimestamp() - now()->getTimestamp())
                : null,
        ]);
    }

    private function questionPayload($question): array
    {
        // Timed exams: never leak answers until result API.
        return [
            'id' => $question->id,
            'question_id' => $question->question_id,
            'version' => $question->version,
            'topic_id' => $question->topic_id,
            'region_id' => $question->region_id,
            'region_display' => $question->region_display,
            'stem' => $question->stem_mobile ?: $question->stem,
            'option_a' => $question->option_a,
            'option_b' => $question->option_b,
            'option_c' => $question->option_c,
            'option_d' => $question->option_d,
            'shuffle_options' => $question->shuffle_options,
            'target_zid' => $question->target_zid,
            'visible_zids' => $question->visibleZidList(),
            'camera_view' => $question->camera_view,
            'model_orientation' => $question->model_orientation,
            'allow_rotate' => $question->allow_rotate,
            'highlight_style' => $question->highlight_style,
        ];
    }
}
