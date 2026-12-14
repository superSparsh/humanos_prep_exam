<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\AnatomyAssetService;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(private AnatomyAssetService $anatomyAssets) {}

    public function index(Request $request)
    {
        $quizzes = Quiz::query()
            ->with('creator')
            ->withCount(['questions', 'attempts'])
            ->when($request->user()->isProfessor(), fn ($q) => $q->where('created_by', $request->user()->id))
            ->when($request->q, fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.quizzes.index', compact('quizzes'));
    }

    public function create()
    {
        $questions = Question::query()->orderBy('question_id')->get(['id', 'question_id', 'stem', 'topic_id']);

        return view('admin.quizzes.form', [
            'quiz' => new Quiz([
                'duration_minutes' => 30,
                'pass_mark' => 50,
                'allow_retakes' => true,
                'is_published' => false,
            ]),
            'questions' => $questions,
            'selectedQuestionIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $quiz = Quiz::query()->create($data);
        $this->syncQuestions($quiz, $request->input('question_ids', []));

        return redirect()->route('admin.quizzes.index')->with('success', 'Quiz created.');
    }

    public function edit(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);

        $questions = Question::query()->orderBy('question_id')->get(['id', 'question_id', 'stem', 'topic_id']);
        $selectedQuestionIds = $quiz->questions()->pluck('questions.id')->all();

        return view('admin.quizzes.form', compact('quiz', 'questions', 'selectedQuestionIds'));
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);
        $quiz->update($this->validated($request));
        $this->syncQuestions($quiz, $request->input('question_ids', []));

        return redirect()->route('admin.quizzes.index')->with('success', 'Quiz updated.');
    }

    public function destroy(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);
        $quiz->delete();

        return redirect()->route('admin.quizzes.index')->with('success', 'Quiz deleted.');
    }

    public function results(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);

        $attempts = $quiz->attempts()
            ->with('user')
            ->whereIn('status', ['submitted', 'expired'])
            ->latest('submitted_at')
            ->paginate(30);

        return view('admin.quizzes.results', compact('quiz', 'attempts'));
    }

    public function preview(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);

        $questions = $quiz->questions()->orderByPivot('sort_order')->get();
        $packZids = $questions
            ->flatMap(fn (Question $q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        $contextManifest = $this->anatomyAssets->contextPackManifest();

        return view('admin.quizzes.preview', [
            'quiz' => $quiz,
            'questions' => $questions,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
            'contextPacks' => $contextManifest['urls'] ?? null,
            'highlightColour' => (string) \App\Support\Settings::get('highlight_colour', '#E85D04'),
        ]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'pass_mark' => ['required', 'integer', 'min:0', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'question_ids' => ['nullable', 'array'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        $data['allow_retakes'] = $request->boolean('allow_retakes');
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['is_published'] = $request->boolean('is_published');

        return collect($data)->except('question_ids')->all();
    }

    protected function syncQuestions(Quiz $quiz, array $questionIds): void
    {
        $sync = [];
        foreach (array_values($questionIds) as $index => $id) {
            $sync[$id] = ['sort_order' => ($index + 1) * 10];
        }
        $quiz->questions()->sync($sync);
    }

    protected function authorizeQuiz(Request $request, Quiz $quiz): void
    {
        if ($request->user()->isProfessor() && $quiz->created_by !== $request->user()->id) {
            abort(403);
        }
    }
}
