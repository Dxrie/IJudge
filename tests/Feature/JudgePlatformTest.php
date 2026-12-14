<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class JudgePlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_admin_player_and_starter_problems(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@codejudge.local')->first();
        $player = User::query()->where('email', 'player@codejudge.local')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertNotNull($player);
        $this->assertFalse($player->is_admin);
        $this->assertGreaterThanOrEqual(2, Problem::query()->count());
    }

    public function test_guests_are_redirected_to_login_and_users_can_authenticate(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/problems')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'player@codejudge.local',
            'password' => 'player12345',
        ])->assertRedirect('/problems');

        $this->assertAuthenticated();
    }

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $player = User::factory()->create(['is_admin' => false]);

        $this->actingAs($player)
            ->get('/admin/problems')
            ->assertForbidden();

        $this->actingAs($player)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_create_problem_with_sanitized_rich_text_and_hidden_testcases(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post('/admin/problems', [
            'title' => 'Echo Integer',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => '1',
            'description' => '<h2>Sample</h2><pre><code>42</code></pre><script>alert(1)</script>',
            'test_cases' => [
                ['input' => "991122\n", 'expected_output' => "991122\n"],
            ],
        ]);

        $response->assertRedirect('/admin/problems');

        $problem = Problem::query()->where('slug', 'echo-integer')->firstOrFail();
        $this->assertStringContainsString('<pre><code>42</code></pre>', $problem->description);
        $this->assertStringNotContainsString('<script>', $problem->description);
        $this->assertDatabaseHas('test_cases', [
            'problem_id' => $problem->id,
            'input' => '991122',
            'expected_output' => '991122',
        ]);
    }

    public function test_problem_workspace_does_not_expose_hidden_test_cases_to_players(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Secret Case Check',
            'slug' => 'secret-case-check',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Sample in description: <pre>1 2</pre></p>',
        ]);

        $problem->testCases()->create([
            'input' => "SECRET_HIDDEN_INPUT_88123\n",
            'expected_output' => "SECRET_HIDDEN_OUTPUT_99456\n",
            'is_sample' => false,
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($player)->get('/problems/'.$problem->slug);

        $response->assertOk();
        $response->assertSee('C (GCC C11)');
        $response->assertSee('Upload .c File');
        $response->assertDontSee('SECRET_HIDDEN_INPUT_88123');
        $response->assertDontSee('SECRET_HIDDEN_OUTPUT_99456');
        $response->assertDontSee('Python 3');
        $response->assertDontSee('C++ (GCC)');
    }

    public function test_only_c_language_is_allowed_for_submissions_and_custom_runs(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'C Only Problem',
            'slug' => 'c-only-problem',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Add two numbers.</p>',
        ]);

        foreach (['python', 'cpp', 'javascript'] as $lang) {
            $this->actingAs($player)
                ->postJson('/problems/'.$problem->slug.'/submit', [
                    'language' => $lang,
                    'code' => 'print(1)',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['language']);

            $this->actingAs($player)
                ->postJson('/problems/'.$problem->slug.'/run', [
                    'language' => $lang,
                    'code' => 'print(1)',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['language']);
        }
    }

    public function test_player_can_run_custom_c_code_and_submit_via_editor_or_file_upload(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Sum Two',
            'slug' => 'sum-two',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Sum two integers.</p>',
        ]);

        $problem->testCases()->create([
            'input' => "10 25\n",
            'expected_output' => "35\n",
            'is_sample' => false,
            'sort_order' => 0,
        ]);

        $validC = <<<'C'
#include <stdio.h>

int main(void) {
    long long a, b;
    if (scanf("%lld %lld", &a, &b) == 2) {
        printf("%lld\n", a + b);
    }
    return 0;
}
C;

        // 1. Custom Run endpoint
        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $validC,
                'custom_input' => "4 9\n",
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'OK',
                'stdout' => "13\n",
            ]);

        // 2. Editor Submit -> AC
        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $validC,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'AC');

        // 3. File Upload Submit -> AC
        $file = UploadedFile::fake()->createWithContent('solution.c', $validC);
        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'upload',
                'code_file' => $file,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'AC');

        // 4. Wrong Answer does not leak hidden test case data
        $wrongC = "#include <stdio.h>\nint main(void){ printf(\"999\\n\"); return 0; }\n";
        $waResponse = $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $wrongC,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'WA');

        $this->assertStringNotContainsString('35', (string) $waResponse->json('submission.error_message'));
        $this->assertStringNotContainsString('10 25', (string) $waResponse->json('submission.error_message'));

        // 5. Compile Error -> CE
        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => 'int main(void) { broken_syntax }',
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'CE');

        $this->assertSame(4, Submission::query()->count());
    }

    public function test_scoreboard_renders_player_results(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::query()->where('email', 'player@codejudge.local')->firstOrFail();

        $this->actingAs($player)
            ->get('/scoreboard')
            ->assertOk()
            ->assertSee('Scoreboard')
            ->assertSee('Player One');
    }

    public function test_submission_debugger_shows_where_submission_failed_for_admin_only(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Debug Target',
            'slug' => 'debug-target',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Double the input integer.</p>',
        ]);

        $problem->testCases()->createMany([
            ['input' => "5511\n", 'expected_output' => "11022\n", 'is_sample' => false, 'sort_order' => 0],
            ['input' => "7722\n", 'expected_output' => "15444\n", 'is_sample' => false, 'sort_order' => 1],
        ]);

        // Off-by-one bug: adds 1 instead of doubling
        $buggyC = <<<'C'
#include <stdio.h>
int main(void) {
    int n;
    if (scanf("%d", &n) == 1) {
        printf("%d\n", n + 1);
    }
    return 0;
}
C;

        $submitResp = $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $buggyC,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'WA');

        // Ensure JSON response never leaks debug_results
        $this->assertNull($submitResp->json('submission.debug_results'));

        $submission = Submission::query()->latest('id')->firstOrFail();

        // Player viewing their submission MUST NOT see admin debugger or hidden test case data
        $playerView = $this->actingAs($player)->get('/submissions/'.$submission->id);
        $playerView->assertOk();
        $playerView->assertDontSee('Submission Debugger');
        $playerView->assertDontSee('5511');
        $playerView->assertDontSee('11022');
        $playerView->assertDontSee('5512');

        // Player cannot trigger admin rejudge
        $this->actingAs($player)
            ->post('/admin/submissions/'.$submission->id.'/rejudge')
            ->assertForbidden();

        // Admin viewing the submission DOES see full debug trace
        $adminView = $this->actingAs($admin)->get('/submissions/'.$submission->id);
        $adminView->assertOk();
        $adminView->assertSee('Submission Debugger');
        $adminView->assertSee('ADMIN ONLY');
        $adminView->assertSee('Test Case #1');
        $adminView->assertSee('First difference at line 1');
        $adminView->assertSee('5511');
        $adminView->assertSee('11022');
        $adminView->assertSee('5512');
        $adminView->assertDontSee('7722'); // Fail-fast stopped after case #1

        // Admin runs "Debug All Test Cases" -> sees both case #1 and case #2
        $this->actingAs($admin)
            ->post('/admin/submissions/'.$submission->id.'/rejudge', ['debug_all' => '1'])
            ->assertRedirect('/submissions/'.$submission->id);

        $fullDebugView = $this->actingAs($admin)->get('/submissions/'.$submission->id);
        $fullDebugView->assertOk();
        $fullDebugView->assertSee('All Test Cases');
        $fullDebugView->assertSee('Test Case #2');
        $fullDebugView->assertSee('7722');
        $fullDebugView->assertSee('15444');
        $fullDebugView->assertSee('7723');
    }

    public function test_admin_can_delete_any_players_submission_while_players_cannot(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Delete Sub Target',
            'slug' => 'delete-sub-target',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Test</p>',
        ]);

        $submission = Submission::create([
            'user_id' => $player->id,
            'problem_id' => $problem->id,
            'language' => 'c',
            'code' => 'int main(void){return 0;}',
            'status' => 'AC',
        ]);

        // Player cannot delete even their own submission
        $this->actingAs($player)
            ->delete('/admin/submissions/'.$submission->id)
            ->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);

        // Admin can delete any player's submission
        $this->actingAs($admin)
            ->delete('/admin/submissions/'.$submission->id)
            ->assertRedirect('/submissions');

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
    }
}
