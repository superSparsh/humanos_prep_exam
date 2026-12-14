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

class AnatomyAssetRemotePackTest extends TestCase
{
    use RefreshDatabase;

    public function test_pack_manifest_returns_cdn_urls_for_remote_assets(): void
    {
        Storage::fake('local');
        $this->seedCdnBase('https://cdn.example.com/anatomy');

        Question::query()->create([
            'question_id' => 'Q-REMOTE-1',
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
            'remote_url' => null,
            'file_size' => 1500000,
            'version' => '20261204',
            'mime' => 'model/gltf-binary',
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        $response = $this->getJson('/api/packs/manifest');

        $response->assertOk();
        $response->assertJsonPath('cdn_base_url', 'https://cdn.example.com/anatomy');
        $response->assertJsonPath('files.0.zid', 'z0171_Humerus_right');
        $response->assertJsonPath('files.0.url', 'https://cdn.example.com/anatomy/z0171_Humerus_right.glb');
        $response->assertJsonPath('files.0.source', 'CDN');
        $this->assertNotEmpty($response->json('pack_version'));
        $this->assertStringNotContainsString('/api/assets/', (string) $response->json('files.0.url'));
    }

    public function test_admin_can_register_remote_asset_without_uploading_file(): void
    {
        $this->seedCdnBase('https://cdn.example.com/anatomy');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->post(route('admin.assets.remote'), [
            'filenames' => "z0171_Humerus_right.glb\nz0172_Radius_right.glb",
            'file_size' => 1200000,
        ]);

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

        $asset = AnatomyAsset::query()->where('zid', 'z0171_Humerus_right')->first();
        $this->assertNotNull($asset);
        $this->assertSame('https://cdn.example.com/anatomy/z0171_Humerus_right.glb', $asset->publicUrl());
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
