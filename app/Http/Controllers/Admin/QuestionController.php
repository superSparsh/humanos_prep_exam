<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Services\QuestionExcelImporter;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $questions = Question::query()
            ->when($request->q, function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('question_id', 'like', $term)
                        ->orWhere('stem', 'like', $term)
                        ->orWhere('topic_id', 'like', $term)
                        ->orWhere('region_id', 'like', $term);
                });
            })
            ->when($request->topic_id, fn ($q) => $q->where('topic_id', $request->topic_id))
            ->when($request->region_id, fn ($q) => $q->where('region_id', $request->region_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.questions.index', compact('questions'));
    }

    public function create()
    {
        return view('admin.questions.form', ['question' => new Question([
            'shuffle_options' => true,
            'allow_rotate' => true,
            'correct_option' => 'A',
            'review_status' => 'Pending',
            'platform' => 'VR + Mobile',
            'language' => 'English',
            'model_orientation' => 'ANATOMICAL',
            'highlight_style' => 'DEFAULT',
        ])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;
        $data['version'] = 1;

        Question::query()->create($data);

        return redirect()->route('admin.questions.index')->with('success', 'Question created.');
    }

    public function edit(Question $question)
    {
        return view('admin.questions.form', compact('question'));
    }

    public function preview(Question $question)
    {
        $modelUrl = null;
        if (filled($question->target_zid)) {
            $asset = AnatomyAsset::query()->where('zid', $question->target_zid)->first();
            $modelUrl = $asset?->publicUrl();
        }

        $contextManifest = app(\App\Services\AnatomyAssetService::class)->contextPackManifest();
        $contextPacks = $contextManifest['urls'] ?? null;
        $highlightColour = (string) \App\Support\Settings::get('highlight_colour', '#E85D04');

        return view('admin.questions.preview', compact('question', 'modelUrl', 'contextPacks', 'highlightColour'));
    }

    public function update(Request $request, Question $question)
    {
        $data = $this->validated($request, $question);
        $data['updated_by'] = $request->user()->id;

        $watch = ['stem', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'key_point', 'target_zid'];
        foreach ($watch as $field) {
            if ((string) $question->{$field} !== (string) ($data[$field] ?? '')) {
                $data['version'] = $question->version + 1;
                break;
            }
        }

        $question->update($data);

        return redirect()->route('admin.questions.index')->with('success', 'Question updated.');
    }

    public function destroy(Question $question)
    {
        $question->delete();

        return redirect()->route('admin.questions.index')->with('success', 'Question deleted.');
    }

    public function importForm()
    {
        return view('admin.questions.import');
    }

    public function import(Request $request, QuestionExcelImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $result = $importer->import($request->file('file'), $request->user());

        return redirect()->route('admin.questions.index')->with(
            'success',
            "Import done. Created {$result['created']}, updated {$result['updated']}, skipped {$result['skipped']}."
        );
    }

    protected function validated(Request $request, ?Question $question = null): array
    {
        $data = $request->validate([
            'question_id' => ['required', 'string', 'max:64', 'unique:questions,question_id,'.($question?->id ?? 'NULL')],
            'topic_id' => ['nullable', 'string', 'max:32'],
            'an_topic' => ['nullable', 'string', 'max:255'],
            'region_id' => ['nullable', 'string', 'max:64'],
            'region_display' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:64'],
            'question_type' => ['nullable', 'string', 'max:64'],
            'difficulty' => ['nullable', 'string', 'max:32'],
            'stem' => ['required', 'string'],
            'option_a' => ['required', 'string', 'max:255'],
            'option_b' => ['required', 'string', 'max:255'],
            'option_c' => ['required', 'string', 'max:255'],
            'option_d' => ['required', 'string', 'max:255'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'rationale_a' => ['nullable', 'string'],
            'rationale_b' => ['nullable', 'string'],
            'rationale_c' => ['nullable', 'string'],
            'rationale_d' => ['nullable', 'string'],
            'key_point' => ['nullable', 'string'],
            'target_zid' => ['nullable', 'string', 'max:120'],
            'visible_zids' => ['nullable', 'string'],
            'camera_view' => ['nullable', 'string', 'max:32'],
            'model_orientation' => ['nullable', 'string', 'max:32'],
            'review_status' => ['nullable', 'string', 'max:64'],
            'cbme_order' => ['nullable', 'integer'],
            'region_order' => ['nullable', 'integer'],
        ]);

        $data['shuffle_options'] = $request->boolean('shuffle_options');
        $data['allow_rotate'] = $request->boolean('allow_rotate');
        $data['hide_all_other_structures'] = $request->boolean('hide_all_other_structures');

        return $data;
    }
}
