<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\Region;
use App\Models\SystemSetting;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@humanos.test'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        $professor = User::query()->updateOrCreate(
            ['email' => 'professor@humanos.test'],
            [
                'name' => 'Dr. Pawar',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PROFESSOR,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'student@humanos.test'],
            [
                'name' => 'Demo Student',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
                'student_code' => 'MBBS-2026-001',
                'is_active' => true,
            ]
        );

        $settings = [
            ['group' => 'content', 'key' => 'schema_version', 'value' => '2.0', 'type' => 'string', 'label' => 'Schema version', 'description' => 'Question bank schema version'],
            ['group' => 'content', 'key' => 'content_version', 'value' => '2026-12-03.1', 'type' => 'string', 'label' => 'Content version', 'description' => 'Bump when questions or packs change'],
            ['group' => 'content', 'key' => 'release_channel', 'value' => 'development', 'type' => 'string', 'label' => 'Release channel', 'description' => 'development or production'],
            ['group' => 'content', 'key' => 'highlight_colour', 'value' => '#E85D04', 'type' => 'string', 'label' => 'Highlight colour', 'description' => '3D target highlight hex'],
            ['group' => 'content', 'key' => 'assets_cdn_base_url', 'value' => '', 'type' => 'string', 'label' => 'Assets CDN base URL', 'description' => 'Host .glb files elsewhere (e.g. https://cdn.example.com/anatomy). App stores metadata only; mobile downloads on demand.'],
            ['group' => 'quiz', 'key' => 'questions_per_score_screen', 'value' => '10', 'type' => 'integer', 'label' => 'Questions per score screen', 'description' => 'Mobile score break interval'],
            ['group' => 'quiz', 'key' => 'default_pass_mark', 'value' => '50', 'type' => 'integer', 'label' => 'Default pass mark %', 'description' => 'Used as default when creating quizzes'],
            ['group' => 'quiz', 'key' => 'default_duration_minutes', 'value' => '30', 'type' => 'integer', 'label' => 'Default quiz duration', 'description' => 'Minutes'],
            ['group' => 'mobile', 'key' => 'gesture_tutorial_seconds', 'value' => '30', 'type' => 'integer', 'label' => 'Gesture tutorial length', 'description' => 'Seconds'],
            ['group' => 'mobile', 'key' => 'offline_sync_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Offline sync enabled', 'description' => 'Allow mobile offline answer sync'],
            ['group' => 'general', 'key' => 'app_name', 'value' => 'HumanOS Exam Prep Lab', 'type' => 'string', 'label' => 'App name', 'description' => 'Shown in UI'],
            ['group' => 'general', 'key' => 'support_email', 'value' => 'support@humanos.test', 'type' => 'string', 'label' => 'Support email', 'description' => 'Help contact'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(['key' => $setting['key']], $setting);
        }

        $region = Region::query()->updateOrCreate(
            ['region_id' => 'UPPER_LIMB'],
            ['name' => 'Upper Limb', 'sort_order' => 1, 'is_active' => true]
        );

        Topic::query()->updateOrCreate(
            ['topic_id' => 'AN08'],
            [
                'name' => 'AN 8 – Features of Individual Bones (Upper Limb)',
                'region_id' => $region->id,
                'sort_order' => 8,
                'is_active' => true,
            ]
        );

        $samples = [
            [
                'question_id' => 'EPL-AN08-001',
                'stem' => 'Rotate the highlighted bone into anatomical position. Which side is it from, and which end faces laterally?',
                'option_a' => 'Right – flattened end lateral',
                'option_b' => 'Left – flattened end lateral',
                'option_c' => 'Right – bulky end lateral',
                'option_d' => 'Left – bulky end lateral',
                'correct_option' => 'A',
                'key_point' => 'Flattened end lateral, convexity forwards, groove down – the lateral end shows the side.',
                'target_zid' => 'z0172_Clavicle_right',
                'visible_zids' => 'z0172_Clavicle_right',
                'camera_view' => 'ANT',
                'model_orientation' => 'RANDOM',
            ],
            [
                'question_id' => 'EPL-AN08-002',
                'stem' => 'A 25-year-old man falls from a motorbike and fractures the middle of the shaft of the highlighted bone. He cannot extend his wrist. Which nerve is most likely injured?',
                'option_a' => 'Radial nerve',
                'option_b' => 'Axillary nerve',
                'option_c' => 'Ulnar nerve',
                'option_d' => 'Median nerve',
                'correct_option' => 'A',
                'key_point' => 'Axillary – surgical neck; radial – mid-shaft; ulnar – medial epicondyle; median – supracondylar fracture.',
                'target_zid' => 'z0171_Humerus_right',
                'visible_zids' => 'z0172_Clavicle_right; z0168_Scapula_right; z0171_Humerus_right; z0169_Radius_right; z0170_Ulna_right',
                'camera_view' => 'POST',
                'model_orientation' => 'ANATOMICAL',
                'rationale_a' => 'Correct. The radial nerve lies in the radial groove at mid-shaft.',
                'rationale_b' => 'The axillary nerve is at risk in surgical-neck fractures.',
            ],
            [
                'question_id' => 'EPL-AN08-003',
                'stem' => 'Identify the highlighted carpal bone.',
                'option_a' => 'Scaphoid',
                'option_b' => 'Lunate',
                'option_c' => 'Trapezium',
                'option_d' => 'Capitate',
                'correct_option' => 'A',
                'key_point' => 'Proximal row (lateral to medial): scaphoid, lunate, triquetrum, pisiform.',
                'target_zid' => 'z0089_Scaphoid_right',
                'visible_zids' => 'z0089_Scaphoid_right; z0087_Lunate_right',
                'camera_view' => 'ANT',
                'model_orientation' => 'ANATOMICAL',
            ],
            [
                'question_id' => 'EPL-AN08-004',
                'stem' => 'The highlighted bone forms synovial joints with which two bones?',
                'option_a' => 'Clavicle and humerus',
                'option_b' => 'Clavicle and sternum',
                'option_c' => 'Humerus and ribs',
                'option_d' => 'Humerus and radius',
                'correct_option' => 'A',
                'key_point' => 'The scapula has two true joints: acromioclavicular and glenohumeral.',
                'target_zid' => 'z0168_Scapula_right',
                'visible_zids' => 'z0168_Scapula_right; z0172_Clavicle_right; z0171_Humerus_right',
                'camera_view' => 'LAT',
                'model_orientation' => 'ANATOMICAL',
            ],
            [
                'question_id' => 'EPL-AN08-005',
                'stem' => 'The highlighted muscle inserts on which part of the humerus?',
                'option_a' => 'Deltoid tuberosity',
                'option_b' => 'Greater tubercle',
                'option_c' => 'Lesser tubercle',
                'option_d' => 'Intertubercular sulcus floor',
                'correct_option' => 'A',
                'key_point' => 'Deltoid inserts on the deltoid tuberosity and abducts the arm after supraspinatus initiates it.',
                'target_zid' => 'z1460_Deltoid_right',
                'visible_zids' => 'z1460_Deltoid_right; z0171_Humerus_right',
                'camera_view' => 'LAT',
                'model_orientation' => 'ANATOMICAL',
            ],
        ];

        $questionIds = [];
        foreach ($samples as $index => $sample) {
            $question = Question::query()->updateOrCreate(
                ['question_id' => $sample['question_id']],
                array_merge($sample, [
                    'version' => 1,
                    'topic_id' => 'AN08',
                    'an_topic' => 'AN 8 – Features of Individual Bones (Upper Limb)',
                    'region_id' => 'UPPER_LIMB',
                    'region_display' => 'Upper Limb',
                    'cbme_order' => ($index + 1) * 10,
                    'category' => 'Bones',
                    'question_type' => $index === 0 ? 'SIDE_3D' : 'CLINICAL_3D',
                    'difficulty' => 'Moderate',
                    'shuffle_options' => true,
                    'allow_rotate' => true,
                    'review_status' => 'Approved',
                    'created_by' => $professor->id,
                    'updated_by' => $professor->id,
                ])
            );
            $questionIds[] = $question->id;
        }

        $quiz = Quiz::query()->updateOrCreate(
            ['title' => 'Upper Limb Bones – Pilot Test'],
            [
                'description' => 'Timed pilot quiz for AN8 features of individual bones.',
                'duration_minutes' => 15,
                'pass_mark' => 50,
                'allow_retakes' => true,
                'max_attempts' => 3,
                'shuffle_questions' => false,
                'is_published' => true,
                'created_by' => $professor->id,
            ]
        );

        $sync = [];
        foreach ($questionIds as $i => $id) {
            $sync[$id] = ['sort_order' => ($i + 1) * 10];
        }
        $quiz->questions()->sync($sync);

        unset($admin);
    }
}
