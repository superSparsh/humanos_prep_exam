<?php

namespace Tests\Feature;

use App\Models\ExamInvite;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamInviteEncryptedLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_exam_link_uses_encrypted_token_not_plain_token(): void
    {
        $invite = $this->makeInvite();

        $url = $invite->publicUrl();

        $this->assertStringNotContainsString($invite->token, $url);
        $this->assertStringContainsString('/e/', $url);
        $this->assertSame($invite->token, ExamInvite::decryptFromUrl($invite->encryptedToken()));
    }

    public function test_encrypted_exam_link_opens_invite_page(): void
    {
        $invite = $this->makeInvite();

        $response = $this->get($invite->publicUrl());

        $response->assertOk();
        $response->assertSee($invite->quiz->title);
        $response->assertDontSee($invite->token);
    }

    public function test_tampered_encrypted_exam_link_returns_not_found(): void
    {
        $invite = $this->makeInvite();
        $payload = $invite->encryptedToken();
        $tampered = substr($payload, 0, -4).'zzzz';

        $this->get(route('exam.invite.show', $tampered))->assertNotFound();
    }

    private function makeInvite(): ExamInvite
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Anatomy Midterm',
            'description' => 'Timed exam',
            'duration_minutes' => 30,
            'pass_mark' => 50,
            'allow_retakes' => false,
            'max_attempts' => 1,
            'shuffle_questions' => false,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        return ExamInvite::query()->create([
            'quiz_id' => $quiz->id,
            'created_by' => $admin->id,
            'token' => ExamInvite::makeToken(),
            'label' => 'Batch A',
            'is_active' => true,
        ]);
    }
}
