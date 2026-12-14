<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Support\Facades\File;

class JudgeService
{
    public function judge(Submission $submission): void
    {
        $submission->update(['status' => 'Judging']);
        $problem = $submission->problem;
        $testCases = $problem->testCases;

        if ($testCases->isEmpty()) {
            // No testcases: mark as Accepted (nothing to check) or Pending
            $submission->update([
                'status' => 'AC',
                'judged_at' => now(),
                'runtime_ms' => 0,
                'error_message' => 'No test cases configured. Submission recorded.',
            ]);
            return;
        }

        $workDir = storage_path('app/judge/' . $submission->id . '_' . uniqid());
        File::ensureDirectoryExists($workDir);

        try {
            $prep = $this->prepare($submission->language, $submission->code, $workDir);
            if (!$prep['ok']) {
                $submission->update([
                    'status' => 'CE',
                    'error_message' => $this->truncate($prep['error'] ?? 'Compilation failed.'),
                    'judged_at' => now(),
                ]);
                return;
            }

            $maxRuntime = 0;
            foreach ($testCases as $index => $testCase) {
                $result = $this->runCase(
                    $prep['command'],
                    $workDir,
                    (string) ($testCase->input ?? ''),
                    (int) $problem->time_limit
                );

                $maxRuntime = max($maxRuntime, $result['runtime_ms']);

                if ($result['timed_out']) {
                    $submission->update([
                        'status' => 'TLE',
                        'runtime_ms' => $maxRuntime,
                        'error_message' => 'Time limit exceeded on test case ' . ($index + 1) . '.',
                        'judged_at' => now(),
                    ]);
                    return;
                }

                if ($result['exit_code'] !== 0) {
                    $err = $result['stderr'] ?: ('Process exited with code ' . $result['exit_code']);
                    $submission->update([
                        'status' => 'RTE',
                        'runtime_ms' => $maxRuntime,
                        'error_message' => $this->truncate('Runtime error on test case ' . ($index + 1) . ":\n" . $err),
                        'judged_at' => now(),
                    ]);
                    return;
                }

                $expected = $this->normalize((string) ($testCase->expected_output ?? ''));
                $actual = $this->normalize($result['stdout']);

                if ($expected !== $actual) {
                    $submission->update([
                        'status' => 'WA',
                        'runtime_ms' => $maxRuntime,
                        'output' => $this->truncate($result['stdout']),
                        'error_message' => 'Wrong answer on test case ' . ($index + 1) . '.',
                        'judged_at' => now(),
                    ]);
                    return;
                }
            }

            $submission->update([
                'status' => 'AC',
                'runtime_ms' => $maxRuntime,
                'output' => 'All test cases passed.',
                'error_message' => null,
                'judged_at' => now(),
            ]);
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    private function prepare(string $language, string $code, string $workDir): array
    {
        return match ($language) {
            'python' => $this->preparePython($code, $workDir),
            'cpp' => $this->prepareCpp($code, $workDir),
            'c' => $this->prepareC($code, $workDir),
            'javascript' => $this->prepareJs($code, $workDir),
            default => ['ok' => false, 'error' => 'Unsupported language.'],
        };
    }

    private function preparePython(string $code, string $workDir): array
    {
        $file = $workDir . '/main.py';
        file_put_contents($file, $code);
        $bin = $this->findBinary(['python3', 'python']);
        if (!$bin) return ['ok' => false, 'error' => 'Python runtime not available on server.'];
        return ['ok' => true, 'command' => [$bin, $file]];
    }

    private function prepareJs(string $code, string $workDir): array
    {
        $file = $workDir . '/main.js';
        file_put_contents($file, $code);
        $bin = $this->findBinary(['node', 'nodejs']);
        if (!$bin) return ['ok' => false, 'error' => 'Node.js runtime not available on server.'];
        return ['ok' => true, 'command' => [$bin, $file]];
    }

    private function prepareCpp(string $code, string $workDir): array
    {
        $src = $workDir . '/main.cpp';
        $out = $workDir . '/main.out';
        file_put_contents($src, $code);
        $compiler = $this->findBinary(['g++']);
        if (!$compiler) return ['ok' => false, 'error' => 'C++ compiler not available on server.'];
        $compile = $this->execCommand([$compiler, '-O2', '-std=c++17', '-pipe', '-o', $out, $src], $workDir, '', 10000);
        if ($compile['exit_code'] !== 0 || !file_exists($out)) {
            return ['ok' => false, 'error' => $compile['stderr'] ?: $compile['stdout'] ?: 'Compilation failed.'];
        }
        return ['ok' => true, 'command' => [$out]];
    }

    private function prepareC(string $code, string $workDir): array
    {
        $src = $workDir . '/main.c';
        $out = $workDir . '/main.out';
        file_put_contents($src, $code);
        $compiler = $this->findBinary(['gcc']);
        if (!$compiler) return ['ok' => false, 'error' => 'C compiler not available on server.'];
        $compile = $this->execCommand([$compiler, '-O2', '-std=c11', '-pipe', '-o', $out, $src], $workDir, '', 10000);
        if ($compile['exit_code'] !== 0 || !file_exists($out)) {
            return ['ok' => false, 'error' => $compile['stderr'] ?: $compile['stdout'] ?: 'Compilation failed.'];
        }
        return ['ok' => true, 'command' => [$out]];
    }

    private function runCase(array $command, string $workDir, string $input, int $timeLimitMs): array
    {
        $result = $this->execCommand($command, $workDir, $input, $timeLimitMs);
        return $result;
    }

    private function execCommand(array $command, string $workDir, string $stdin, int $timeoutMs): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $start = microtime(true);
        $process = proc_open($command, $descriptors, $pipes, $workDir, [
            'PATH' => getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
        ]);

        if (!is_resource($process)) {
            return ['stdout' => '', 'stderr' => 'Failed to start process.', 'exit_code' => 1, 'timed_out' => false, 'runtime_ms' => 0];
        }

        fwrite($pipes[0], $stdin);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $timedOut = false;
        $timeoutSeconds = max(0.1, $timeoutMs / 1000);

        while (true) {
            $status = proc_get_status($process);
            $stdout .= stream_get_contents($pipes[1]);
            $stderr .= stream_get_contents($pipes[2]);

            if (!$status['running']) {
                break;
            }

            $elapsed = microtime(true) - $start;
            if ($elapsed > $timeoutSeconds) {
                $timedOut = true;
                proc_terminate($process, 9);
                break;
            }
            usleep(10000);
        }

        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $runtimeMs = (int) ((microtime(true) - $start) * 1000);

        // If terminated, proc_close may return -1; treat timeout as special
        if ($timedOut) {
            $exitCode = -1;
        }

        return [
            'stdout' => $stdout,
            'stderr' => $stderr,
            'exit_code' => $timedOut ? -1 : $exitCode,
            'timed_out' => $timedOut,
            'runtime_ms' => $runtimeMs,
        ];
    }

    private function normalize(string $text): string
    {
        // Normalize line endings and trim trailing whitespace per line and overall
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $lines = array_map(fn($l) => rtrim($l, " \t"), $lines);
        // remove trailing empty lines
        while (count($lines) > 0 && $lines[count($lines) - 1] === '') {
            array_pop($lines);
        }
        return implode("\n", $lines);
    }

    private function truncate(string $text, int $limit = 8000): string
    {
        if (strlen($text) <= $limit) return $text;
        return substr($text, 0, $limit) . "\n... (truncated)";
    }

    private function findBinary(array $names): ?string
    {
        foreach ($names as $name) {
            $path = trim((string) shell_exec('command -v ' . escapeshellarg($name) . ' 2>/dev/null'));
            if ($path !== '') return $path;
        }
        return null;
    }
}
