<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnswerLog;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $attemptQuery = QuizAttempt::query()->whereIn('status', ['submitted', 'expired']);
        if ($user->isProfessor()) {
            $attemptQuery->whereHas('quiz', fn ($q) => $q->where('created_by', $user->id));
        }

        $summary = [
            'attempts' => (clone $attemptQuery)->count(),
            'avg_score' => round((clone $attemptQuery)->avg('score_percent') ?? 0, 1),
            'pass_rate' => round((((clone $attemptQuery)->where('passed', true)->count()) / max(1, (clone $attemptQuery)->count())) * 100, 1),
            'active_students' => User::query()->where('role', User::ROLE_STUDENT)->where('is_active', true)->count(),
        ];

        $byQuiz = Quiz::query()
            ->withCount(['attempts' => fn ($q) => $q->whereIn('status', ['submitted', 'expired'])])
            ->withAvg(['attempts as avg_score' => fn ($q) => $q->whereIn('status', ['submitted', 'expired'])], 'score_percent')
            ->when($user->isProfessor(), fn ($q) => $q->where('created_by', $user->id))
            ->orderByDesc('attempts_count')
            ->take(12)
            ->get();

        $hardQuestions = AnswerLog::query()
            ->select('question_id', DB::raw('COUNT(*) as total'), DB::raw('SUM(is_correct) as correct_count'))
            ->groupBy('question_id')
            ->having('total', '>=', 1)
            ->orderByRaw('(SUM(is_correct) / COUNT(*)) asc')
            ->take(10)
            ->get();

        return view('admin.analytics.index', compact('summary', 'byQuiz', 'hardQuestions'));
    }
}
