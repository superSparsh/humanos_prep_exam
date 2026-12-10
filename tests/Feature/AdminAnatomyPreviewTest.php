<?php

namespace Tests\Feature;

use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminAnatomyPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_asset_question_and_quiz_previews_embed_model_viewer_src(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('anatomy/z0171_Humerus_right.glb', 'fake-glb');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $asset = AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => 'anatomy/z0171_Humerus_right.glb',
            'remote_url' => null,
            'file_size' => 2048,
            'version' => '20260304',
            'mime' => 'model/gltf-binary',
        ]);

        $question = Question::query()->create([
            'question_id' => 'Q-PREV-1',
            'version' => 1,
            'stem' => 'Identify the highlighted bone',
            'option_a' => 'Humerus',
            'option_b' => 'Radius',
            'option_c' => 'Ulna',
            'option_d' => 'Scapula',
            'correct_option' => 'A',
            'target_zid' => 'z0171_Humerus_right',
            'visible_zids' => 'z0171_Humerus_right',
            'camera_view' => 'ANT',
            'review_status' => 'Approved',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Preview Pack Quiz',
            'description' => 'Has 3D',
            'duration_minutes' => 15,
            'pass_mark' => 50,
            'allow_retakes' => true,
            'max_attempts' => 3,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);
        $quiz->questions()->sync([$question->id => ['sort_order' => 10]]);

        $assetPreview = $this->actingAs($admin)
            ->get(route('admin.assets.preview', $asset));
        $assetPreview->assertOk();
        $assetPreview->assertSee('class="anatomy-viewer anatomy-viewer--lg"', false);
        $assetPreview->assertSee('asset-preview', false);
        $assetPreview->assertDontSee('asset-studio', false);
        $assetPreview->assertSee('<model-viewer', false);
        $assetPreview->assertSee('/api/assets/'.$asset->id.'/download', false);

        $questionPreview = $this->actingAs($admin)
            ->get(route('admin.questions.preview', $question));
        $questionPreview->assertOk();
        $questionPreview->assertSee('class="anatomy-viewer anatomy-viewer--lg"', false);
        $questionPreview->assertSee('preview-stem', false);
        $questionPreview->assertSee('preview-option', false);
        $questionPreview->assertSee('<model-viewer', false);
        $questionPreview->assertSee('/api/assets/'.$asset->id.'/download', false);

        $quizPreview = $this->actingAs($admin)
            ->get(route('admin.quizzes.preview', $quiz));
        $quizPreview->assertOk();
        $quizPreview->assertSee('class="anatomy-viewer anatomy-viewer--md"', false);
        $quizPreview->assertSee('quiz-preview-hero', false);
        $quizPreview->assertSee('preview-option', false);
        $quizPreview->assertSee('<model-viewer', false);
        $quizPreview->assertSee('/api/assets/'.$asset->id.'/download', false);
    }

    public function test_local_asset_download_is_served_inline_for_model_viewer(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('anatomy/z0171_Humerus_right.glb', 'fake-glb-bytes');

        $asset = AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => 'anatomy/z0171_Humerus_right.glb',
            'remote_url' => null,
            'file_size' => 14,
            'version' => '20260304',
            'mime' => 'model/gltf-binary',
        ]);

        $url = URL::temporarySignedRoute(
            'api.assets.download',
            now()->addHour(),
            ['asset' => $asset->id]
        );

        $response = $this->get($url);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'model/gltf-binary');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('fake-glb-bytes', $response->streamedContent());
    }
}
