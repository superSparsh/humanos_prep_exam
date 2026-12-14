<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Region;
use App\Models\SystemSetting;
use App\Models\Topic;
use App\Services\AnatomyAssetService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContentController extends Controller
{
    public function __construct(private AnatomyAssetService $anatomyAssets) {}

    public function bootstrap()
    {
        return response()->json([
            'content_version' => Settings::get('content_version', '1.0'),
            'schema_version' => Settings::get('schema_version', '2.0'),
            'questions_per_score_screen' => Settings::get('questions_per_score_screen', 10),
            'highlight_colour' => Settings::get('highlight_colour', '#E85D04'),
            'settings' => SystemSetting::query()
                ->whereIn('group', ['content', 'quiz', 'mobile'])
                ->get()
                ->mapWithKeys(fn ($s) => [$s->key => $s->castedValue()]),
        ]);
    }

    public function regions()
    {
        $counts = $this->questionBaseQuery()
            ->select('region_id', DB::raw('count(*) as questions_count'))
            ->whereNotNull('region_id')
            ->where('region_id', '!=', '')
            ->groupBy('region_id')
            ->pluck('questions_count', 'region_id');

        $rows = Region::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Region $region) => [
                'id' => $region->id,
                'region_id' => $region->region_id,
                'name' => $region->name,
                'sort_order' => $region->sort_order,
                'questions_count' => (int) ($counts[$region->region_id] ?? 0),
            ])
            ->filter(fn (array $row) => $row['questions_count'] > 0)
            ->values();

        foreach ($counts as $regionId => $count) {
            if ($rows->contains(fn (array $row) => $row['region_id'] === $regionId)) {
                continue;
            }
            $rows->push([
                'id' => null,
                'region_id' => $regionId,
                'name' => $regionId,
                'sort_order' => 999,
                'questions_count' => (int) $count,
            ]);
        }

        return response()->json(['data' => $rows->values()]);
    }

    public function topics()
    {
        $counts = $this->questionBaseQuery()
            ->select('topic_id', DB::raw('count(*) as questions_count'))
            ->whereNotNull('topic_id')
            ->where('topic_id', '!=', '')
            ->groupBy('topic_id')
            ->pluck('questions_count', 'topic_id');

        $rows = Topic::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Topic $topic) => [
                'id' => $topic->id,
                'topic_id' => $topic->topic_id,
                'name' => $topic->name,
                'region_id' => $topic->region_id,
                'sort_order' => $topic->sort_order,
                'questions_count' => (int) ($counts[$topic->topic_id] ?? 0),
            ])
            ->filter(fn (array $row) => $row['questions_count'] > 0)
            ->values();

        foreach ($counts as $topicId => $count) {
            if ($rows->contains(fn (array $row) => $row['topic_id'] === $topicId)) {
                continue;
            }
            $rows->push([
                'id' => null,
                'topic_id' => $topicId,
                'name' => $topicId,
                'region_id' => null,
                'sort_order' => 999,
                'questions_count' => (int) $count,
            ]);
        }

        return response()->json(['data' => $rows->values()]);
    }

    private function questionBaseQuery()
    {
        return Question::query()
            ->when(
                Settings::get('release_channel', 'development') === 'production',
                fn ($q) => $q->whereIn('review_status', ['Approved', 'Approved with edits'])
            );
    }

    public function questions(Request $request)
    {
        $questions = Question::query()
            ->when($request->topic_id, fn ($q) => $q->where('topic_id', $request->topic_id))
            ->when($request->region_id, fn ($q) => $q->where('region_id', $request->region_id))
            ->when(
                Settings::get('release_channel', 'development') === 'production',
                fn ($q) => $q->whereIn('review_status', ['Approved', 'Approved with edits'])
            )
            ->orderBy('cbme_order')
            ->get();

        return response()->json(['data' => $questions]);
    }

    public function quizzes()
    {
        $quizzes = Quiz::query()
            ->where('is_published', true)
            ->withCount('questions')
            ->latest()
            ->get()
            ->filter(fn (Quiz $quiz) => $quiz->isAvailable())
            ->values();

        return response()->json(['data' => $quizzes]);
    }

    public function packManifest(Request $request)
    {
        $request->validate([
            'topic_id' => ['nullable', 'string'],
            'region_id' => ['nullable', 'string'],
            'quiz_id' => ['nullable', 'integer', 'exists:quizzes,id'],
        ]);

        $query = Question::query();

        if ($request->quiz_id) {
            $quiz = Quiz::query()->with('questions')->findOrFail($request->quiz_id);
            $zids = $quiz->questions->flatMap(fn (Question $q) => $q->visibleZidList())->unique()->values();
        } else {
            $query->when($request->topic_id, fn ($q) => $q->where('topic_id', $request->topic_id))
                ->when($request->region_id, fn ($q) => $q->where('region_id', $request->region_id));
            $zids = $query->get()->flatMap(fn (Question $q) => $q->visibleZidList())->unique()->values();
        }

        return response()->json(
            $this->anatomyAssets->buildPackManifest($zids)
        );
    }

    public function downloadAsset(Request $request, AnatomyAsset $asset)
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        if (! $asset->isLocal()) {
            return redirect()->away($asset->publicUrl());
        }

        // Inline stream so model-viewer / fetch can load the GLB (not a forced download).
        return Storage::disk('local')->response(
            $asset->path,
            $asset->filename,
            [
                'Content-Type' => $asset->mime ?: 'model/gltf-binary',
                'Content-Disposition' => 'inline; filename="'.$asset->filename.'"',
                'Access-Control-Allow-Origin' => '*',
            ]
        );
    }
}
