<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Region;
use App\Models\Topic;
use App\Services\AnatomyAssetService;
use App\Services\QuizAttemptService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PracticeController extends Controller
{
    public function __construct(
        private QuizAttemptService $attempts,
        private AnatomyAssetService $anatomyAssets,
    ) {}

    public function hub()
    {
        return view('student.practice.hub');
    }

    public function cbme()
    {
        $counts = $this->questionBaseQuery()
            ->select('topic_id', DB::raw('count(*) as questions_count'))
            ->whereNotNull('topic_id')
            ->where('topic_id', '!=', '')
            ->groupBy('topic_id')
            ->pluck('questions_count', 'topic_id');

        $topics = Topic::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Topic $topic) use ($counts) {
                $topic->setAttribute('questions_count', (int) ($counts[$topic->topic_id] ?? 0));

                return $topic;
            })
            ->filter(fn (Topic $topic) => $topic->questions_count > 0)
            ->values();

        // Topics present on questions but missing from topics table.
        foreach ($counts as $topicId => $count) {
            if ($topics->contains(fn (Topic $t) => $t->topic_id === $topicId)) {
                continue;
            }
            $topics->push(new Topic([
                'topic_id' => $topicId,
                'name' => $topicId,
                'questions_count' => (int) $count,
            ]));
        }

        return view('student.practice.cbme', compact('topics'));
    }

    public function regions()
    {
        $counts = $this->questionBaseQuery()
            ->select('region_id', DB::raw('count(*) as questions_count'))
            ->whereNotNull('region_id')
            ->where('region_id', '!=', '')
            ->groupBy('region_id')
            ->pluck('questions_count', 'region_id');

        $regions = Region::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Region $region) use ($counts) {
                $region->setAttribute('questions_count', (int) ($counts[$region->region_id] ?? 0));

                return $region;
            })
            ->filter(fn (Region $region) => $region->questions_count > 0)
            ->values();

        foreach ($counts as $regionId => $count) {
            if ($regions->contains(fn (Region $r) => $r->region_id === $regionId)) {
                continue;
            }
            $regions->push(new Region([
                'region_id' => $regionId,
                'name' => $regionId,
                'questions_count' => (int) $count,
            ]));
        }

        return view('student.practice.regions', compact('regions'));
    }

    public function prepareCbme(string $topicId)
    {
        return $this->prepare('cbme', $topicId);
    }

    public function prepareRegion(string $regionId)
    {
        return $this->prepare('region', $regionId);
    }

    public function startCbme(Request $request, string $topicId)
    {
        $attempt = $this->attempts->startPractice($request->user(), 'cbme', $topicId);

        return redirect()->route('student.exams.take', ['attempt' => $attempt, 'q' => 1]);
    }

    public function startRegion(Request $request, string $regionId)
    {
        $attempt = $this->attempts->startPractice($request->user(), 'region', $regionId);

        return redirect()->route('student.exams.take', ['attempt' => $attempt, 'q' => 1]);
    }

    private function prepare(string $mode, string $key)
    {
        $questions = $this->questionsFor($mode, $key);
        abort_if($questions->isEmpty(), 404);

        $title = $mode === 'cbme'
            ? (Topic::query()->where('topic_id', $key)->value('name') ?: $key)
            : (Region::query()->where('region_id', $key)->value('name') ?: $key);

        $quiz = new Quiz([
            'title' => $title,
            'description' => $mode === 'cbme'
                ? 'CBME learning practice'
                : 'Region-based learning practice',
            // Kept on model for prepare shell comments; not shown in UI.
            'duration_minutes' => 0,
            'pass_mark' => 0,
        ]);
        $quiz->setAttribute('questions_count', $questions->count());

        $packZids = $questions
            ->flatMap(fn (Question $q) => $q->visibleZidList())
            ->filter()
            ->unique()
            ->values();

        $startAction = $mode === 'cbme'
            ? route('student.practice.cbme.start', $key)
            : route('student.practice.regions.start', $key);

        return view('student.practice.prepare', [
            'quiz' => $quiz,
            'packManifest' => $this->anatomyAssets->buildPackManifest($packZids),
            'startAction' => $startAction,
            'mode' => $mode,
            'practiceKey' => $key,
        ]);
    }

    private function questionsFor(string $mode, string $key)
    {
        $query = $this->questionBaseQuery();

        if ($mode === 'cbme') {
            $query->where('topic_id', $key)->orderBy('cbme_order');
        } else {
            $query->where('region_id', $key)->orderBy('region_order');
        }

        return $query->get();
    }

    private function questionBaseQuery()
    {
        return Question::query()
            ->when(
                Settings::get('release_channel', 'development') === 'production',
                fn ($q) => $q->whereIn('review_status', ['Approved', 'Approved with edits'])
            );
    }
}
