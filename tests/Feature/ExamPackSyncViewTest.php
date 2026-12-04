<?php

namespace Tests\Feature;

use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamPackSyncViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_take_page_includes_pack_sync_viewer_for_target_zid(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $question = Question::query()->create([
            'question_id' => 'Q-PACK-1',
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

        AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => 'anatomy/z0171_Humerus_right.glb',
            'remote_url' => null,
            'file_size' => 2048,
            'version' => '20260304',
            'mime' => 'model/gltf-binary',
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Pack Sync Pilot',
            'description' => 'Has 3D assets',
            'duration_minutes' => 15,
            'pass_mark' => 50,
            'allow_retakes' => true,
            'max_attempts' => 3,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);
        $quiz->questions()->sync([$question->id => ['sort_order' => 10]]);

        $this->actingAs($student)
            ->post(route('student.exams.start', $quiz))
            ->assertRedirect();

        $attempt = QuizAttempt::query()
            ->where('user_id', $student->id)
            ->where('quiz_id', $quiz->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($attempt);

        $response = $this->actingAs($student)
            ->get(route('student.exams.take', ['attempt' => $attempt, 'q' => 1]));

        $response->assertOk();
        $response->assertSee('3D pack sync', false);
        $response->assertSee('id="anatomy-viewer"', false);
        $response->assertSee('z0171_Humerus_right', false);
        $response->assertSee('pack_version', false);
        $response->assertSee('api\/assets\/', false);
    }

    public function test_local_asset_public_url_prefers_signed_download_over_cdn(): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => 'assets_cdn_base_url'],
            [
                'group' => 'content',
                'value' => 'https://cdn.example.com/anatomy',
                'type' => 'string',
                'label' => 'Assets CDN base URL',
                'description' => 'test',
            ]
        );
        Settings::flush();

        $asset = AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => 'anatomy/z0171_Humerus_right.glb',
            'remote_url' => null,
            'file_size' => 2048,
            'version' => '20260304',
            'mime' => 'model/gltf-binary',
        ]);

        $url = $asset->publicUrl();

        $this->assertStringContainsString('/api/assets/'.$asset->id.'/download', $url);
        $this->assertStringNotContainsString('cdn.example.com', $url);
    }
}
