<?php

namespace App\Http\Controllers;

use App\Models\AnswerLog;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $quizzes = Quiz::query()
                ->where('is_published', true)
                ->withCount('questions')
                ->latest()
                ->take(8)
                ->get()
                ->filter(fn (Quiz $quiz) => $quiz->isAvailable());

            $attempts = QuizAttempt::query()
                ->with('quiz')
                ->where('user_id', $user->id)
                ->latest()
                ->take(8)
                ->get();

            return view('dashboard.student', compact('quizzes', 'attempts'));
        }

        $stats = [
            'students' => User::query()->where('role', User::ROLE_STUDENT)->count(),
            'professors' => User::query()->where('role', User::ROLE_PROFESSOR)->count(),
            'questions' => Question::query()->count(),
            'quizzes' => $user->isAdmin()
                ? Quiz::query()->count()
                : Quiz::query()->where('created_by', $user->id)->count(),
            'attempts' => $user->isAdmin()
                ? QuizAttempt::query()->whereIn('status', ['submitted', 'expired'])->count()
                : QuizAttempt::query()
                    ->whereIn('status', ['submitted', 'expired'])
                    ->whereHas('quiz', fn ($q) => $q->where('created_by', $user->id))
                    ->count(),
            'accuracy' => round((AnswerLog::query()->where('is_correct', true)->count() / max(1, AnswerLog::query()->count())) * 100, 1),
        ];

        $recentAttempts = QuizAttempt::query()
            ->with(['quiz', 'user'])
            ->when($user->isProfessor(), fn ($q) => $q->whereHas('quiz', fn ($qq) => $qq->where('created_by', $user->id)))
            ->latest()
            ->take(10)
            ->get();

        return view('dashboard.staff', compact('stats', 'recentAttempts'));
    }
}
