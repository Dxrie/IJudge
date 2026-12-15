<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\Submission;
use App\Models\User;
use App\Services\ProblemImportService;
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
        $this->assertSame(Problem::INPUT_MODE_STDIN, $problem->input_mode);
        $this->assertDatabaseHas('test_cases', [
            'problem_id' => $problem->id,
            'input' => '991122',
            'expected_output' => '991122',
        ]);
    }

    public function test_admin_can_create_file_input_problem_and_player_sees_input_mode(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $this->actingAs($admin)->post('/admin/problems', [
            'title' => 'Read From File',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => '1',
            'description' => '<p>Read two integers from testdata.in and print their sum.</p>',
            'input_mode' => 'file',
            'test_cases' => [
                ['input' => "10 25\n", 'expected_output' => "35\n"],
            ],
        ])->assertRedirect('/admin/problems');

        $problem = Problem::query()->where('slug', 'read-from-file')->firstOrFail();
        $this->assertSame('file', $problem->input_mode);

        $workspace = $this->actingAs($player)->get('/problems/'.$problem->slug);
        $workspace->assertOk();
        $workspace->assertSee('Input: FILE (testdata.in)');
        $workspace->assertSee('Custom Input (testdata.in)');
        $workspace->assertDontSee('10 25');

        $fileSolution = <<<'C'
#include <stdio.h>

int main(void) {
    FILE *input = fopen("testdata.in", "r");
    int a, b;
    if (input && fscanf(input, "%d %d", &a, &b) == 2) {
        printf("%d\n", a + b);
    }
    return 0;
}
C;

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $fileSolution,
                'custom_input' => "4 9\n",
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'OK',
                'stdout' => "13\n",
            ]);

        $stdinSolution = <<<'C'
#include <stdio.h>

int main(void) {
    int a, b;
    if (scanf("%d %d", &a, &b) == 2) {
        printf("%d\n", a + b);
    }
    return 0;
}
C;

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $stdinSolution,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'WA');

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'c',
                'submission_mode' => 'editor',
                'code' => $fileSolution,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'AC');

        $adminDebug = $this->actingAs($admin)
            ->get('/submissions/'.Submission::query()->latest('id')->firstOrFail()->id);
        $adminDebug->assertOk();
        $adminDebug->assertSee('Input (testdata.in)');
    }

    public function test_admin_cannot_set_an_unknown_input_mode(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/problems', [
            'title' => 'Invalid Input Mode',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'description' => '<p>Test</p>',
            'input_mode' => 'socket',
        ])->assertSessionHasErrors('input_mode');

        $this->assertDatabaseMissing('problems', ['slug' => 'invalid-input-mode']);
    }

    public function test_admin_can_download_yaml_problem_template(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.problems.template'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/yaml; charset=utf-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="problem-template.yml"');
        $response->assertSee('test_cases:');
        $response->assertSee('input_mode: stdin');

        $parsed = app(ProblemImportService::class)->parse((string) $response->getContent());
        $this->assertCount(2, $parsed['test_cases']);
        $this->assertSame('stdin', $parsed['input_mode']);
    }

    public function test_admin_can_import_a_markdown_yaml_problem_with_test_cases(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $yaml = <<<'YAML'
title: "YAML Challenge"
slug: "yaml-challenge"
difficulty: medium
time_limit: 2000
memory_limit: 512
is_visible: true
input_mode: file
description: |
  ## Summary
  Add **two** numbers from `testdata.in`.

  ### Sample
  ```
  10 25
  ```

  <script>alert(1)</script>
test_cases:
  - input: "10 25\n"
    expected_output: "35\n"
  - input: |
      3 4
    expected_output: |
      7
YAML;

        $this->actingAs($admin)->post(route('admin.problems.import.store'), [
            'problem_file' => UploadedFile::fake()->createWithContent('challenge.yml', $yaml),
        ])->assertRedirect('/admin/problems/yaml-challenge/edit');

        $problem = Problem::query()->where('slug', 'yaml-challenge')->firstOrFail();

        $this->assertSame('file', $problem->input_mode);
        $this->assertStringContainsString('<h2>Summary</h2>', $problem->description);
        $this->assertStringContainsString('<strong>two</strong>', $problem->description);
        $this->assertStringContainsString('<pre><code>10 25</code></pre>', $problem->description);
        $this->assertStringNotContainsString('<script>', $problem->description);
        $this->assertSame(2, $problem->testCases()->count());
        $this->assertDatabaseHas('test_cases', [
            'problem_id' => $problem->id,
            'input' => "10 25\n",
            'expected_output' => "35\n",
            'sort_order' => 0,
        ]);
    }

    public function test_yaml_import_reports_parse_errors_without_creating_a_problem(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.problems.import.store'), [
            'problem_file' => UploadedFile::fake()->createWithContent('broken.yml', "title: [unterminated\n"),
        ])->assertSessionHasErrors('problem_file');

        $this->assertSame(0, Problem::query()->count());
    }

    public function test_non_admin_cannot_import_or_download_problem_yaml(): void
    {
        $player = User::factory()->create(['is_admin' => false]);

        $this->actingAs($player)->get(route('admin.problems.import'))->assertForbidden();
        $this->actingAs($player)->get(route('admin.problems.template'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.problems.import.store'), [
            'problem_file' => UploadedFile::fake()->createWithContent('challenge.yml', 'title: Test'),
        ])->assertForbidden();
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
        $response->assertSee('C++17 (G++)');
        $response->assertSee('Python 3');
        $response->assertSee('Upload File');
        $response->assertSee('Input: STDIN');
        $response->assertDontSee('SECRET_HIDDEN_INPUT_88123');
        $response->assertDontSee('SECRET_HIDDEN_OUTPUT_99456');
    }

    public function test_supported_languages_are_accepted_and_unsupported_languages_are_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Language Validation Problem',
            'slug' => 'language-validation-problem',
            'difficulty' => 'easy',
            'time_limit' => 1000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Echo.</p>',
        ]);

        $problem->testCases()->create([
            'input' => "hello\n",
            'expected_output' => "hello\n",
            'is_sample' => false,
            'sort_order' => 0,
        ]);

        foreach (['javascript', 'ruby', 'java'] as $lang) {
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

        // Supported languages pass validation (they may compile/run depending on runtime availability).
        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'cpp',
                'submission_mode' => 'editor',
                'code' => "#include <iostream>\nint main(){std::cout<<\"hi\\n\";return 0;}\n",
                'custom_input' => '',
            ])
            ->assertOk()
            ->assertJsonMissingValidationErrors(['language']);

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'python',
                'submission_mode' => 'editor',
                'code' => "print('hi')\n",
                'custom_input' => '',
            ])
            ->assertOk()
            ->assertJsonMissingValidationErrors(['language']);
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

    public function test_player_can_submit_cpp_and_python_solutions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $player = User::factory()->create(['is_admin' => false]);

        $problem = Problem::create([
            'title' => 'Sum Three Ways',
            'slug' => 'sum-three-ways',
            'difficulty' => 'easy',
            'time_limit' => 2000,
            'memory_limit' => 256,
            'is_visible' => true,
            'created_by' => $admin->id,
            'description' => '<p>Sum two integers.</p>',
        ]);

        $problem->testCases()->create([
            'input' => "2 3\n",
            'expected_output' => "5\n",
            'is_sample' => false,
            'sort_order' => 0,
        ]);

        $cpp = <<<'CPP'
#include <iostream>
using namespace std;
int main() {
    long long a, b;
    if (cin >> a >> b) cout << (a + b) << "\n";
    return 0;
}
CPP;

        $python = <<<'PY'
import sys
data = sys.stdin.read().strip().split()
if len(data) >= 2:
    print(int(data[0]) + int(data[1]))
PY;

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'cpp',
                'submission_mode' => 'editor',
                'code' => $cpp,
                'custom_input' => "10 20\n",
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'OK',
                'stdout' => "30\n",
            ]);

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'cpp',
                'submission_mode' => 'editor',
                'code' => $cpp,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'AC')
            ->assertJsonPath('submission.language', 'CPP');

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/run', [
                'language' => 'python',
                'submission_mode' => 'editor',
                'code' => $python,
                'custom_input' => "7 8\n",
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'OK',
                'stdout' => "15\n",
            ]);

        $this->actingAs($player)
            ->postJson('/problems/'.$problem->slug.'/submit', [
                'language' => 'python',
                'submission_mode' => 'editor',
                'code' => $python,
            ])
            ->assertOk()
            ->assertJsonPath('submission.status', 'AC')
            ->assertJsonPath('submission.language', 'PYTHON');
    }

    public function test_guest_can_register_with_username_email_and_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'newplayer',
            'email' => 'newplayer@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/problems');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'newplayer',
            'email' => 'newplayer@example.com',
            'is_admin' => false,
        ]);
    }
}
