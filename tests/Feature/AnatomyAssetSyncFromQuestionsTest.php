<?php

namespace Tests\Feature;

use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnatomyAssetSyncFromQuestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_from_questions_registers_missing_cdn_assets(): void
    {
        $this->seedCdnBase('https://cdn.example.com/anatomy');

        Question::query()->create([
            'question_id' => 'Q-SYNC-1',
            'version' => 1,
            'stem' => 'Identify the structure',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_option' => 'A',
            'target_zid' => 'z0171_Humerus_right',
            'visible_zids' => 'z0171_Humerus_right;z0172_Radius_right',
            'review_status' => 'Approved',
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->post(route('admin.assets.sync'));

        $response->assertRedirect();
        $this->assertDatabaseHas('anatomy_assets', [
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => '',
        ]);
        $this->assertDatabaseHas('anatomy_assets', [
            'zid' => 'z0172_Radius_right',
            'filename' => 'z0172_Radius_right.glb',
        ]);
    }

    public function test_pack_manifest_includes_pack_version_for_offline_cache(): void
    {
        Storage::fake('local');
        $this->seedCdnBase('https://cdn.example.com/anatomy');

        Question::query()->create([
            'question_id' => 'Q-SYNC-2',
            'version' => 1,
            'stem' => 'Identify the structure',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_option' => 'A',
            'target_zid' => 'z0171_Humerus_right',
            'visible_zids' => 'z0171_Humerus_right',
            'review_status' => 'Approved',
        ]);

        AnatomyAsset::query()->create([
            'zid' => 'z0171_Humerus_right',
            'filename' => 'z0171_Humerus_right.glb',
            'path' => '',
            'file_size' => 2048,
            'version' => 'v1',
            'mime' => 'model/gltf-binary',
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        $response = $this->getJson('/api/packs/manifest');

        $response->assertOk();
        $response->assertJsonStructure([
            'cdn_base_url',
            'pack_version',
            'total_files',
            'total_size',
            'missing_zids',
            'files' => [
                ['zid', 'filename', 'size', 'version', 'source', 'url'],
            ],
        ]);
        $this->assertNotEmpty($response->json('pack_version'));
        $response->assertJsonPath('files.0.url', 'https://cdn.example.com/anatomy/z0171_Humerus_right.glb');
    }

    private function seedCdnBase(string $url): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => 'assets_cdn_base_url'],
            [
                'group' => 'content',
                'value' => $url,
                'type' => 'string',
                'label' => 'Assets CDN base URL',
                'description' => 'test',
            ]
        );
        Settings::flush();
    }
}
