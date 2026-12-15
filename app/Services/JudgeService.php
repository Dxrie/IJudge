<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\Submission;
use Illuminate\Support\Facades\File;

class JudgeService
{
    private const int MAX_OUTPUT_BYTES = 131072;

    /**
     * Supported judge languages and their runtime configuration.
     *
     * @return array<string, array{label: string, extension: string, source: string, compile: ?list<string>, run: list<string>|string, find: list<string>, compile_display: string}>
     */
    public static function languageConfig(string $language): ?array
    {
        return match ($language) {
            'c' => [
                'label' => 'C (GCC C11)',
                'extension' => 'c',
                'source' => 'main.c',
                'binary' => 'main.out',
                'compile' => ['__CC__', '-O2', '-std=c11', '-Wall', '-pipe', '-o', 'main.out', 'main.c', '-lm'],
                'compile_display' => 'gcc -O2 -std=c11 -Wall -pipe -o main.out main.c -lm',
                'compiler_names' => ['gcc'],
                'run' => ['./main.out'],
            ],
            'cpp' => [
                'label' => 'C++17 (G++)',
                'extension' => 'cpp',
                'source' => 'main.cpp',
                'binary' => 'main.out',
                'compile' => ['__CC__', '-O2', '-std=c++17', '-Wall', '-pipe', '-o', 'main.out', 'main.cpp', '-lm'],
                'compile_display' => 'g++ -O2 -std=c++17 -Wall -pipe -o main.out main.cpp -lm',
                'compiler_names' => ['g++'],
                'run' => ['./main.out'],
            ],
            'python' => [
                'label' => 'Python 3',
                'extension' => 'py',
                'source' => 'main.py',
                'binary' => null,
                'compile' => ['__CC__', '-m', 'py_compile', 'main.py'],
                'compile_display' => 'python3 -m py_compile main.py',
                'compiler_names' => ['python3', 'python'],
                'run' => ['__CC__', '-u', 'main.py'],
            ],
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function supportedLanguages(): array
    {
        return ['c', 'cpp', 'python'];
    }

    /**
     * Compile and judge a submission against hidden test cases while recording admin-only debug telemetry.
     */
    public function judge(Submission $submission, bool $stopOnFailure = true): void
    {
        $submission->update(['status' => 'Judging']);
        $problem = $submission->problem;
        $testCases = $problem->testCases()->get();
        $config = self::languageConfig($submission->language);

        if (! $config) {
            $submission->update([
                'status' => 'CE',
                'error_message' => 'Unsupported language: '.$submission->language.'. Allowed: C, C++, Python.',
                'debug_results' => [
                    'mode' => $stopOnFailure ? 'fail_fast' : 'full_debug',
                    'compiler' => [
                        'command' => '',
                        'exit_code' => 1,
                        'stderr' => 'Unsupported language: '.$submission->language,
                        'stdout' => '',
                    ],
                    'total_cases' => $testCases->count(),
                    'cases' => [],
                ],
                'judged_at' => now(),
            ]);

            return;
        }

        if ($testCases->isEmpty()) {
            $submission->update([
                'status' => 'AC',
                'judged_at' => now(),
                'runtime_ms' => 0,
                'output' => 'No test cases configured.',
                'error_message' => null,
                'debug_results' => [
                    'mode' => $stopOnFailure ? 'fail_fast' : 'full_debug',
                    'compiler' => null,
                    'total_cases' => 0,
                    'cases' => [],
                ],
            ]);

            return;
        }

        $workDir = storage_path('app/judge/'.$submission->id.'_'.uniqid('', true));
        File::ensureDirectoryExists($workDir);

        try {
            $prep = $this->prepare($submission->language, $submission->code, $workDir);
            $compilerMeta = $prep['compiler'] ?? [
                'command' => $config['compile_display'],
                'exit_code' => $prep['ok'] ? 0 : 1,
                'stderr' => $prep['error'] ?? '',
                'stdout' => '',
            ];

            if (! $prep['ok']) {
                $submission->update([
                    'status' => 'CE',
                    'error_message' => $this->truncate($prep['error'] ?? 'Compilation failed.'),
                    'debug_results' => [
                        'mode' => $stopOnFailure ? 'fail_fast' : 'full_debug',
                        'compiler' => $compilerMeta,
                        'total_cases' => $testCases->count(),
                        'cases' => [],
                    ],
                    'judged_at' => now(),
                ]);

                return;
            }

            $maxRuntime = 0;
            $totalCases = $testCases->count();
            $inputMode = (string) ($problem->input_mode ?? Problem::INPUT_MODE_STDIN);
            $debugCases = [];
            $firstFailureStatus = null;
            $firstFailureMessage = null;

            foreach ($testCases as $index => $testCase) {
                $caseNumber = $index + 1;
                $rawInput = (string) ($testCase->input ?? '');
                $rawExpected = (string) ($testCase->expected_output ?? '');

                $result = $this->execCommand(
                    $prep['command'],
                    $workDir,
                    $rawInput,
                    (int) $problem->time_limit,
                    $inputMode
                );

                $maxRuntime = max($maxRuntime, $result['runtime_ms']);
                $caseStatus = 'AC';
                $mismatchLine = null;
                $caseFailureMessage = null;

                if ($result['timed_out']) {
                    $caseStatus = 'TLE';
                    $caseFailureMessage = "Time limit exceeded on test case {$caseNumber} of {$totalCases}.";
                } elseif ($result['exit_code'] !== 0) {
                    $caseStatus = 'RTE';
                    $err = $result['stderr'] !== '' ? $result['stderr'] : ('Process exited with code '.$result['exit_code']);
                    $caseFailureMessage = $this->truncate("Runtime error on test case {$caseNumber} of {$totalCases}:\n{$err}");
                } else {
                    $expected = $this->normalize($rawExpected);
                    $actual = $this->normalize($result['stdout']);

                    if ($expected !== $actual) {
                        $caseStatus = 'WA';
                        $mismatchLine = $this->findFirstMismatchLine($expected, $actual);
                        $caseFailureMessage = "Wrong answer on test case {$caseNumber} of {$totalCases}.";
                    }
                }

                $debugCases[] = [
                    'case_number' => $caseNumber,
                    'test_case_id' => $testCase->id,
                    'status' => $caseStatus,
                    'runtime_ms' => $result['runtime_ms'],
                    'exit_code' => $result['exit_code'],
                    'timed_out' => $result['timed_out'],
                    'input_mode' => $inputMode,
                    'input' => $this->truncate($rawInput),
                    'expected_output' => $this->truncate($rawExpected),
                    'actual_output' => $this->truncate($result['stdout']),
                    'stderr' => $this->truncate($result['stderr']),
                    'mismatch_line' => $mismatchLine,
                ];

                if ($caseStatus !== 'AC' && $firstFailureStatus === null) {
                    $firstFailureStatus = $caseStatus;
                    $firstFailureMessage = $caseFailureMessage;
                }

                if ($caseStatus !== 'AC' && $stopOnFailure) {
                    break;
                }
            }

            if ($firstFailureStatus !== null) {
                $submission->update([
                    'status' => $firstFailureStatus,
                    'runtime_ms' => $maxRuntime,
                    'output' => null,
                    'error_message' => $firstFailureMessage,
                    'debug_results' => [
                        'mode' => $stopOnFailure ? 'fail_fast' : 'full_debug',
                        'compiler' => $compilerMeta,
                        'total_cases' => $totalCases,
                        'cases' => $debugCases,
                    ],
                    'judged_at' => now(),
                ]);

                return;
            }

            $submission->update([
                'status' => 'AC',
                'runtime_ms' => $maxRuntime,
                'output' => "All {$totalCases} test cases passed.",
                'error_message' => null,
                'debug_results' => [
                    'mode' => $stopOnFailure ? 'fail_fast' : 'full_debug',
                    'compiler' => $compilerMeta,
                    'total_cases' => $totalCases,
                    'cases' => $debugCases,
                ],
                'judged_at' => now(),
            ]);
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * Compile (when needed) and execute code against a player's custom input without accessing hidden test cases.
     *
     * @return array{ok: bool, status: string, runtime_ms: int, stdout: string, stderr: string, error: ?string}
     */
    public function runCustom(string $code, string $input, int $timeLimitMs = 1000, string $language = 'c', string $inputMode = Problem::INPUT_MODE_STDIN): array
    {
        $config = self::languageConfig($language);
        if (! $config) {
            return [
                'ok' => false,
                'status' => 'CE',
                'runtime_ms' => 0,
                'stdout' => '',
                'stderr' => '',
                'error' => 'Unsupported language: '.$language.'.',
            ];
        }

        $workDir = storage_path('app/judge/run_'.uniqid('', true));
        File::ensureDirectoryExists($workDir);

        try {
            $prep = $this->prepare($language, $code, $workDir);
            if (! $prep['ok']) {
                return [
                    'ok' => false,
                    'status' => 'CE',
                    'runtime_ms' => 0,
                    'stdout' => '',
                    'stderr' => $this->truncate($prep['compiler']['stderr'] ?? ''),
                    'error' => $this->truncate($prep['error'] ?? 'Compilation failed.'),
                ];
            }

            $result = $this->execCommand($prep['command'], $workDir, $input, $timeLimitMs, $inputMode);

            if ($result['timed_out']) {
                return [
                    'ok' => false,
                    'status' => 'TLE',
                    'runtime_ms' => $result['runtime_ms'],
                    'stdout' => $this->truncate($result['stdout']),
                    'stderr' => $this->truncate($result['stderr']),
                    'error' => "Time limit exceeded ({$timeLimitMs} ms).",
                ];
            }

            if ($result['exit_code'] !== 0) {
                $err = $result['stderr'] !== '' ? $result['stderr'] : ('Process exited with code '.$result['exit_code']);

                return [
                    'ok' => false,
                    'status' => 'RTE',
                    'runtime_ms' => $result['runtime_ms'],
                    'stdout' => $this->truncate($result['stdout']),
                    'stderr' => $this->truncate($err),
                    'error' => $this->truncate($err),
                ];
            }

            return [
                'ok' => true,
                'status' => 'OK',
                'runtime_ms' => $result['runtime_ms'],
                'stdout' => $this->truncate($result['stdout']),
                'stderr' => $this->truncate($result['stderr']),
                'error' => null,
            ];
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * Compile or syntax-check source code for the selected language.
     *
     * @return array{ok: bool, command?: list<string>, error?: string, compiler: array{command: string, exit_code: int, stderr: string, stdout: string}}
     */
    private function prepare(string $language, string $code, string $workDir): array
    {
        $config = self::languageConfig($language);
        if (! $config) {
            return [
                'ok' => false,
                'error' => 'Unsupported language: '.$language.'.',
                'compiler' => [
                    'command' => '',
                    'exit_code' => 1,
                    'stderr' => 'Unsupported language: '.$language.'.',
                    'stdout' => '',
                ],
            ];
        }

        $sourcePath = $workDir.'/'.$config['source'];
        file_put_contents($sourcePath, $code);

        $compiler = $this->findBinary($config['compiler_names']);
        $commandDisplay = $config['compile_display'];

        if (! $compiler) {
            $label = $config['label'];
            $names = implode('/', $config['compiler_names']);

            return [
                'ok' => false,
                'error' => "{$label} runtime/compiler ({$names}) is not available on the server.",
                'compiler' => [
                    'command' => $commandDisplay,
                    'exit_code' => 127,
                    'stderr' => "{$label} runtime/compiler ({$names}) is not available on the server.",
                    'stdout' => '',
                ],
            ];
        }

        // Compile / syntax-check step
        $compileCommand = array_map(
            fn (string $part): string => $part === '__CC__' ? $compiler : $part,
            $config['compile']
        );

        $compile = $this->execCommand($compileCommand, $workDir, '', 10000);
        $compilerMeta = [
            'command' => $commandDisplay,
            'exit_code' => $compile['exit_code'],
            'stderr' => $this->truncate($compile['stderr']),
            'stdout' => $this->truncate($compile['stdout']),
        ];

        $binaryPath = $config['binary'] ? $workDir.'/'.$config['binary'] : null;
        $compileFailed = $compile['exit_code'] !== 0 || ($binaryPath !== null && ! file_exists($binaryPath));

        if ($compileFailed) {
            $error = $compile['stderr'] !== '' ? $compile['stderr'] : ($compile['stdout'] !== '' ? $compile['stdout'] : 'Compilation failed.');

            return [
                'ok' => false,
                'error' => $error,
                'compiler' => $compilerMeta,
            ];
        }

        $runCommand = $config['run'];
        if (is_string($runCommand)) {
            $runCommand = [$runCommand];
        }
        $runCommand = array_map(function (string $part) use ($compiler, $workDir): string {
            if ($part === '__CC__') {
                return $compiler;
            }
            if ($part === './main.out') {
                return $workDir.'/main.out';
            }

            return $part;
        }, $runCommand);

        return [
            'ok' => true,
            'command' => array_values($runCommand),
            'compiler' => $compilerMeta,
        ];
    }

    /**
     * Find the 1-based line number where two normalized outputs first differ.
     */
    private function findFirstMismatchLine(string $expected, string $actual): int
    {
        $expectedLines = $expected === '' ? [] : explode("\n", $expected);
        $actualLines = $actual === '' ? [] : explode("\n", $actual);
        $max = max(count($expectedLines), count($actualLines));

        for ($i = 0; $i < $max; $i++) {
            if (($expectedLines[$i] ?? null) !== ($actualLines[$i] ?? null)) {
                return $i + 1;
            }
        }

        return 1;
    }

    /**
     * Execute a compiled binary or command with a strict wall-clock timeout and output cap.
     *
     * @param  list<string>  $command
     * @param  string  $inputMode  stdin or file
     * @return array{stdout: string, stderr: string, exit_code: int, timed_out: bool, runtime_ms: int}
     */
    private function execCommand(array $command, string $workDir, string $input, int $timeoutMs, string $inputMode = Problem::INPUT_MODE_STDIN): array
    {
        if ($inputMode === Problem::INPUT_MODE_FILE && file_put_contents($workDir.'/'.Problem::INPUT_FILE_NAME, $input) === false) {
            return [
                'stdout' => '',
                'stderr' => 'Failed to write test input file '.Problem::INPUT_FILE_NAME.'.',
                'exit_code' => 1,
                'timed_out' => false,
                'runtime_ms' => 0,
            ];
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $start = microtime(true);
        $process = proc_open($command, $descriptors, $pipes, $workDir, [
            'PATH' => getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
        ]);

        if (! is_resource($process)) {
            return [
                'stdout' => '',
                'stderr' => 'Failed to start process.',
                'exit_code' => 1,
                'timed_out' => false,
                'runtime_ms' => 0,
            ];
        }

        fwrite($pipes[0], $inputMode === Problem::INPUT_MODE_FILE ? '' : $input);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $timedOut = false;
        $timeoutSeconds = max(0.1, $timeoutMs / 1000);

        while (true) {
            $status = proc_get_status($process);
            $stdout .= $this->readBounded($pipes[1], self::MAX_OUTPUT_BYTES - strlen($stdout));
            $stderr .= $this->readBounded($pipes[2], self::MAX_OUTPUT_BYTES - strlen($stderr));

            if (! $status['running']) {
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

        $stdout .= $this->readBounded($pipes[1], self::MAX_OUTPUT_BYTES - strlen($stdout));
        $stderr .= $this->readBounded($pipes[2], self::MAX_OUTPUT_BYTES - strlen($stderr));
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $runtimeMs = (int) ((microtime(true) - $start) * 1000);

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

    /**
     * Read up to $remaining bytes from a non-blocking stream without exceeding the buffer cap.
     *
     * @param  resource  $stream
     */
    private function readBounded($stream, int $remaining): string
    {
        if ($remaining <= 0) {
            stream_get_contents($stream, 8192);

            return '';
        }

        $chunk = stream_get_contents($stream, $remaining);

        return $chunk === false ? '' : $chunk;
    }

    /**
     * Normalize line endings and trailing whitespace for output comparison.
     */
    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $lines = array_map(fn (string $line): string => rtrim($line, " \t"), $lines);

        while (count($lines) > 0 && $lines[count($lines) - 1] === '') {
            array_pop($lines);
        }

        return implode("\n", $lines);
    }

    /**
     * Truncate long compiler or runtime output strings.
     */
    private function truncate(string $text, int $limit = 8000): string
    {
        if (strlen($text) <= $limit) {
            return $text;
        }

        return substr($text, 0, $limit)."\n... (truncated)";
    }

    /**
     * Locate an executable binary on the host PATH.
     *
     * @param  list<string>  $names
     */
    private function findBinary(array $names): ?string
    {
        foreach ($names as $name) {
            $path = trim((string) shell_exec('command -v '.escapeshellarg($name).' 2>/dev/null'));
            if ($path !== '') {
                return $path;
            }
        }

        return null;
    }
}
