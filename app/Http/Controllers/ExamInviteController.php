<?php

namespace App\Http\Controllers;

use App\Models\ExamInvite;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuizAttemptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamInviteController extends Controller
{
    public function __construct(private QuizAttemptService $attempts) {}

    public function show(string $token)
    {
        $invite = ExamInvite::findByUrlTokenOrFail($token)->load('quiz');

        return view('exam.invite', [
            'invite' => $invite,
            'quiz' => $invite->quiz,
            'usable' => $invite->isUsable(),
        ]);
    }

    public function start(Request $request, string $token)
    {
        $invite = ExamInvite::findByUrlTokenOrFail($token)->load('quiz');

        if (! $invite->isUsable()) {
            throw ValidationException::withMessages([
                'invite' => 'This exam link is invalid, expired, or already used.',
            ]);
        }

        if (Auth::check()) {
            $user = $request->user();
            if (! $user->isStudent() && ! $user->canManageContent()) {
                throw ValidationException::withMessages([
                    'invite' => 'Only student accounts can take this exam via invite.',
                ]);
            }
        } else {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
                'student_code' => ['nullable', 'string', 'max:64'],
            ]);

            $user = User::query()->where('email', $data['email'])->first();

            if ($user && ! $user->isStudent()) {
                throw ValidationException::withMessages([
                    'email' => 'This email belongs to a staff account. Use a student email.',
                ]);
            }

            if (! $user) {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'student_code' => $data['student_code'] ?: null,
                    'role' => User::ROLE_STUDENT,
                    'is_active' => true,
                    'password' => Hash::make(Str::random(32)),
                ]);
            }

            Auth::login($user);
            $request->session()->regenerate();
        }

        $attempt = $this->attempts->start($invite->quiz, Auth::user(), 'web', $invite->token);

        $invite->update([
            'used_at' => now(),
            'used_by' => Auth::id(),
            'quiz_attempt_id' => $attempt->id,
            'is_active' => false,
        ]);

        // Pause timer until live take; sync 3D on ready page first.
        $attempt->update(['expires_at' => null]);

        return redirect()->route('student.exams.ready', $attempt);
    }

    public function store(Request $request, Quiz $quiz)
    {
        abort_unless($request->user()->canManageContent(), 403);
        if ($request->user()->isProfessor() && $quiz->created_by !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'expires_at' => ['nullable', 'date'],
            'count' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $count = $data['count'] ?? 1;
        $created = [];

        for ($i = 0; $i < $count; $i++) {
            $created[] = ExamInvite::query()->create([
                'quiz_id' => $quiz->id,
                'created_by' => $request->user()->id,
                'token' => ExamInvite::makeToken(),
                'label' => $data['label'] ?: 'One-time link #'.($i + 1),
                'expires_at' => $data['expires_at'] ?? null,
                'is_active' => true,
            ]);
        }

        return redirect()
            ->route('admin.quizzes.invites', $quiz)
            ->with('success', count($created).' one-time exam link(s) created.')
            ->with('new_invite_url', $created[0]->publicUrl());
    }

    public function index(Request $request, Quiz $quiz)
    {
        abort_unless($request->user()->canManageContent(), 403);
        if ($request->user()->isProfessor() && $quiz->created_by !== $request->user()->id) {
            abort(403);
        }

        $invites = $quiz->invites()->latest()->paginate(30);

        return view('admin.quizzes.invites', compact('quiz', 'invites'));
    }

    public function destroy(Request $request, Quiz $quiz, ExamInvite $invite)
    {
        abort_unless($request->user()->canManageContent(), 403);
        abort_unless($invite->quiz_id === $quiz->id, 404);

        if ($request->user()->isProfessor() && $quiz->created_by !== $request->user()->id) {
            abort(403);
        }

        $invite->delete();

        return back()->with('success', 'Invite link deleted.');
    }
}
