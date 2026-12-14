<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AnatomyAssetService;
use App\Services\QuizAttemptService;
use App\Support\Settings;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(
        private QuizAttemptService $attempts,
        private AnatomyAssetService $anatomyAssets,
    ) {}

    public function index()
    {
        $quizzes = Quiz::query()
            ->where('is_published', true)
            ->withCount('questions')
            ->latest()
            ->get()
            ->filter(fn (Quiz $quiz) => $quiz->isAvailable());

        return view('student.exams.index', compact('quizzes'));
    }

    /**
     * Pre-exam screen: auto-sync all quiz 3D assets, then student begins (timer starts on start()).
     */
    public function prepare(Request $request, Quiz $quiz)
    {
        abort_unless($quiz->is_published || $request->user()->canManageContent(), 404);
        if (! $quiz->isAvailable() && ! $request->user()->canManageContent()) {
            return redirect()->route('student.exams.index')
                ->withErrors(['quiz' => 'This quiz is not available.']);
        }

        $quiz->loadCount('questions');
        $questions = $quiz->questions()->orderByPivot('sort_order')->get();
        $packZids = $questions
            ->flatMap(fn (Question $q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        return view('student.exams.prepare', [
            'quiz' => $quiz,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
        ]);
    }

    public function start(Request $request, Quiz $quiz)
    {
        $attempt = $this->attempts->start($quiz, $request->user(), 'web');
        // Timer arms on first take() load so prepare/ready sync does not burn exam time.
        $attempt->update(['expires_at' => null]);

        return redirect()->route('student.exams.take', ['attempt' => $attempt, 'q' => 1]);
    }

    /**
     * Invite flow: sync pack for an already-created attempt, then enter live exam.
     */
    public function ready(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if (! $attempt->isOpen()) {
            return redirect()->route('student.exams.result', $attempt);
        }

        $quiz = $attempt->quiz()->withCount('questions')->first();
        $questions = $this->attempts->orderedQuestions($attempt);
        $packZids = $questions
            ->flatMap(fn (Question $q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        return view('student.exams.ready', [
            'quiz' => $quiz,
            'attempt' => $attempt,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
        ]);
    }

    public function take(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if (! $attempt->isOpen()) {
            $this->attempts->finalize($attempt, expire: $attempt->status === 'in_progress');

            return redirect()->route('student.exams.result', $attempt);
        }

        // Client: remove exam timer feel — keep commented for later.
        // Arm the timer on first entry to the live exam (after prepare / invite ready sync).
        // if ($attempt->expires_at === null && $attempt->platform !== 'web-practice') {
        //     $attempt->update([
        //         'expires_at' => now()->addMinutes(max(1, (int) $attempt->quiz->duration_minutes)),
        //         'started_at' => $attempt->started_at ?? now(),
        //     ]);
        //     $attempt->refresh();
        // }
        if ($attempt->started_at === null) {
            $attempt->update(['started_at' => now()]);
            $attempt->refresh();
        }

        // Keep order stable for older attempts created before question_order existed.
        if (empty($attempt->question_order)) {
            $orderedIds = $attempt->quiz->questions()->orderByPivot('sort_order')->pluck('questions.id')->all();
            $attempt->update(['question_order' => $orderedIds]);
        }

        $questions = $this->attempts->orderedQuestions($attempt);
        $total = $questions->count();
        abort_if($total === 0, 422, 'This quiz has no questions.');

        $index = max(1, min((int) $request->query('q', 1), $total));
        $question = $questions[$index - 1];

        $answerRows = $attempt->answers()->get()->keyBy('question_id');
        $currentAnswer = $answerRows->get($question->id);

        $palette = $questions->map(function (Question $q, int $i) use ($answerRows) {
            $row = $answerRows->get($q->id);

            return [
                'number' => $i + 1,
                'id' => $q->id,
                'answered' => filled($row?->selected_option),
                'review' => (bool) ($row?->marked_for_review),
            ];
        });

        $answeredCount = $palette->where('answered', true)->count();
        $reviewCount = $palette->where('review', true)->count();

        $packZids = $questions
            ->flatMap(fn (Question $q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        $isPractice = ($attempt->platform === 'web-practice') || true; // practice feel for all web takes

        return view('student.exams.take', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'questions' => $questions,
            'question' => $question,
            'index' => $index,
            'total' => $total,
            'currentAnswer' => $currentAnswer,
            'palette' => $palette,
            'answeredCount' => $answeredCount,
            'reviewCount' => $reviewCount,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
            'highlightColour' => (string) Settings::get('highlight_colour', '#E85D04'),
            'isPractice' => $isPractice,
            'feedback' => $this->feedbackPayload($question, $currentAnswer),
        ]);
    }

    private function feedbackPayload(Question $question, $currentAnswer): ?array
    {
        if (! $currentAnswer || ! filled($currentAnswer->selected_option)) {
            return null;
        }

        $selected = strtoupper((string) $currentAnswer->selected_option);
        $correct = strtoupper((string) $question->correct_option);

        return [
            'selected_option' => $selected,
            'correct_option' => $correct,
            'is_correct' => $selected === $correct,
            'rationale' => $question->rationaleFor($selected),
            'correct_rationale' => $selected === $correct ? null : $question->rationaleFor($correct),
            'key_point' => $question->key_point,
            'options' => $question->optionsMap(),
        ];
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
        abort_unless(in_array($question->id, $order, true) || $attempt->quiz->questions()->where('questions.id', $question->id)->exists(), 422);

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
            'ok' => true,
            'answered' => filled($answer->selected_option),
            'review' => (bool) $answer->marked_for_review,
            'selected_option' => $answer->selected_option,
            // Point 2: immediate feedback after answering
            'is_correct' => $selected !== null ? $selected === $correct : null,
            'correct_option' => $correct,
            'rationale' => $selected ? $question->rationaleFor($selected) : null,
            'correct_rationale' => ($selected && $selected !== $correct) ? $question->rationaleFor($correct) : null,
            'key_point' => $question->key_point,
            'options' => $question->optionsMap(),
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $attempt = $this->attempts->submit($attempt);

        return redirect()->route('student.exams.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        if ($attempt->status === 'in_progress') {
            $attempt = $this->attempts->finalize($attempt, expire: true);
        }

        $attempt->load(['quiz', 'answers.question']);

        $packZids = $attempt->answers
            ->map(fn ($answer) => $answer->question)
            ->filter()
            ->flatMap(fn (Question $question) => $question->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        return view('student.exams.result', [
            'attempt' => $attempt,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
            'contextPacks' => $this->anatomyAssets->contextPackManifest(),
            'highlightColour' => (string) Settings::get('highlight_colour', '#E85D04'),
        ]);
    }

    public function history(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $attempts = QuizAttempt::query()
            ->with('quiz')
            ->where('user_id', $request->user()->id)
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';
                $query->where(function ($inner) use ($term, $q) {
                    $inner->whereHas('quiz', fn ($quiz) => $quiz->where('title', 'like', $term))
                        ->orWhere('status', 'like', $term)
                        ->orWhere('score_percent', 'like', $term);
                    if (is_numeric($q)) {
                        $inner->orWhere('score_percent', (float) $q);
                    }
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('student.exams.history', compact('attempts', 'q'));
    }
}
