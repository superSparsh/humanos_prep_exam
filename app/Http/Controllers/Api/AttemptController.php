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

        return response()->json(['data' => $attempt->load('quiz')]);
    }

    public function answer(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'selected_option' => ['nullable', 'in:A,B,C,D'],
            'time_taken_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $question = Question::query()->findOrFail($data['question_id']);
        $answer = $this->attempts->saveAnswer(
            $attempt,
            $question,
            $data['selected_option'] ?? null,
            $data['time_taken_seconds'] ?? null
        );

        return response()->json(['data' => $answer]);
    }

    public function submit(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
        $attempt = $this->attempts->submit($attempt);

        return response()->json(['data' => $attempt]);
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
        ]);

        $user = $request->user();
        $inserted = 0;

        foreach ($data['answers'] as $row) {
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
