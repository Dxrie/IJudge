<?php

namespace Database\Seeders;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with an admin account, a player account, and starter C problems.
     */
    public function run(): void
    {
        $adminEmail = (string) env('SEED_ADMIN_EMAIL', 'admin@codejudge.local');
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'admin12345');
        $userEmail = (string) env('SEED_USER_EMAIL', 'player@codejudge.local');
        $userPassword = (string) env('SEED_USER_PASSWORD', 'player12345');

        $admin = User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Administrator',
                'password' => Hash::make($adminPassword),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => $userEmail],
            [
                'name' => 'Player One',
                'password' => Hash::make($userPassword),
                'is_admin' => false,
                'email_verified_at' => now(),
            ]
        );

        if (Problem::query()->count() === 0) {
            $sumProblem = Problem::query()->create([
                'title' => 'Sum of Two Integers',
                'slug' => 'sum-of-two-integers',
                'difficulty' => 'easy',
                'time_limit' => 1000,
                'memory_limit' => 256,
                'is_visible' => true,
                'created_by' => $admin->id,
                'description' => <<<'HTML'
<p>Given two integers <code>a</code> and <code>b</code> from standard input, output their sum <code>a + b</code>.</p>
<h3>Input Format</h3>
<p>A single line containing two space-separated integers <code>a</code> and <code>b</code>.</p>
<h3>Constraints</h3>
<ul>
<li><code>-10^9 &lt;= a, b &lt;= 10^9</code></li>
</ul>
<h3>Output Format</h3>
<p>Print a single integer representing <code>a + b</code>.</p>
<h3>Sample Input 1</h3>
<pre>3 5</pre>
<h3>Sample Output 1</h3>
<pre>8</pre>
<h3>Sample Input 2</h3>
<pre>-10 4</pre>
<h3>Sample Output 2</h3>
<pre>-6</pre>
HTML,
            ]);

            $sumProblem->testCases()->createMany([
                ['input' => "3 5\n", 'expected_output' => "8\n", 'is_sample' => false, 'sort_order' => 0],
                ['input' => "-10 4\n", 'expected_output' => "-6\n", 'is_sample' => false, 'sort_order' => 1],
                ['input' => "1000000 2500000\n", 'expected_output' => "3500000\n", 'is_sample' => false, 'sort_order' => 2],
            ]);

            $maxProblem = Problem::query()->create([
                'title' => 'Maximum Element in Array',
                'slug' => 'maximum-element-in-array',
                'difficulty' => 'medium',
                'time_limit' => 1000,
                'memory_limit' => 256,
                'is_visible' => true,
                'created_by' => $admin->id,
                'description' => <<<'HTML'
<p>You are given an integer <code>N</code> followed by <code>N</code> integers. Find and print the maximum value among them.</p>
<h3>Input Format</h3>
<ul>
<li>The first line contains a single integer <code>N</code> (<code>1 &lt;= N &lt;= 100000</code>).</li>
<li>The second line contains <code>N</code> space-separated integers <code>A[i]</code> (<code>-10^9 &lt;= A[i] &lt;= 10^9</code>).</li>
</ul>
<h3>Output Format</h3>
<p>Print a single integer: the maximum element in the array.</p>
<h3>Sample Input</h3>
<pre>5
4 -2 19 7 11</pre>
<h3>Sample Output</h3>
<pre>19</pre>
HTML,
            ]);

            $maxProblem->testCases()->createMany([
                ['input' => "5\n4 -2 19 7 11\n", 'expected_output' => "19\n", 'is_sample' => false, 'sort_order' => 0],
                ['input' => "3\n-50 -12 -99\n", 'expected_output' => "-12\n", 'is_sample' => false, 'sort_order' => 1],
                ['input' => "1\n42\n", 'expected_output' => "42\n", 'is_sample' => false, 'sort_order' => 2],
            ]);
        }
    }
}
