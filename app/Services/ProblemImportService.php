<?php

namespace App\Services;

use App\Models\Problem;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class ProblemImportService
{
    /**
     * @return array{title: string, slug: ?string, difficulty: string, time_limit: int, memory_limit: int, description: string, input_mode: string, is_visible: bool, test_cases: list<array{input: string, expected_output: string}>}
     */
    public function parse(string $contents): array
    {
        try {
            $data = Yaml::parse($contents);
        } catch (ParseException $exception) {
            throw new InvalidArgumentException('The YAML file could not be parsed: '.$exception->getMessage(), 0, $exception);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException('The YAML file must contain a single problem definition with named fields.');
        }

        $cases = $data['test_cases'] ?? null;
        if (! is_array($cases) || $cases === []) {
            throw new InvalidArgumentException('The YAML file must contain a test_cases list with at least one case.');
        }

        $testCases = [];
        foreach (array_values($cases) as $index => $case) {
            if (! is_array($case)) {
                throw new InvalidArgumentException('test_cases entry '.($index + 1).' must be a mapping.');
            }

            $input = $this->caseString($case, $index, 'input');
            $expected = $this->caseString($case, $index, 'expected_output', 'expected');

            if (trim($input) === '' && trim($expected) === '') {
                continue;
            }

            $testCases[] = [
                'input' => str_replace("\r", '', $input),
                'expected_output' => str_replace("\r", '', $expected),
            ];
        }

        if ($testCases === []) {
            throw new InvalidArgumentException('At least one test case must have an input or expected_output value.');
        }

        $slug = $this->string($data, 'slug');
        if ($slug === '') {
            $slug = null;
        }

        return [
            'title' => $this->string($data, 'title') ?? '',
            'slug' => $slug,
            'difficulty' => $this->string($data, 'difficulty') ?? 'easy',
            'time_limit' => $this->integer($data, 'time_limit', 1000),
            'memory_limit' => $this->integer($data, 'memory_limit', 256),
            'description' => $this->string($data, 'description') ?? '',
            'input_mode' => $this->string($data, 'input_mode') ?? Problem::INPUT_MODE_STDIN,
            'is_visible' => $this->boolean($data, 'is_visible', true),
            'test_cases' => $testCases,
        ];
    }

    public function resolveUniqueSlug(?string $slug, string $title): string
    {
        $base = Str::slug($slug ?: $title);
        if ($base === '') {
            $base = 'problem';
        }

        $candidate = $base;
        $suffix = 2;

        while (Problem::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function template(): string
    {
        return <<<'YAML'
# IJudge problem import template
# Fill in the fields below, save as .yml, then upload at /admin/problems/import.

title: "Example: Sum Two Numbers"
slug: "sum-two-numbers"          # optional; generated from the title when omitted
difficulty: easy                 # easy | medium | hard
time_limit: 1000                 # milliseconds
memory_limit: 256                # MB
is_visible: true
input_mode: stdin                # stdin | file (file mode reads testdata.in)

# Markdown or HTML is accepted. Markdown is converted to safe HTML automatically.
description: |
  ## Description
  Read two integers `a` and `b` from input and print their sum.

  ## Input
  Two integers separated by a space.

  ## Output
  A single integer: `a + b`.

  ## Sample Input
  ```
  10 25
  ```

  ## Sample Output
  ```
  35
  ```

# Hidden judge test cases. Input is piped to stdin or written to testdata.in,
# depending on input_mode above.
test_cases:
  - input: |
      10 25
    expected_output: |
      35
  - input: |
      3 4
    expected_output: |
      7
YAML;
    }

    private function string(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (! is_scalar($data[$key])) {
            throw new InvalidArgumentException($key.' must be a single text value.');
        }

        return trim((string) $data[$key]);
    }

    private function integer(array $data, string $key, int $default): int|string
    {
        if (! array_key_exists($key, $data)) {
            return $default;
        }

        $value = $data[$key];

        return is_numeric($value) ? (int) $value : (is_scalar($value) ? (string) $value : $default);
    }

    private function boolean(array $data, string $key, bool $default): bool
    {
        if (! array_key_exists($key, $data)) {
            return $default;
        }

        $value = $data[$key];
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            return match ($normalized) {
                'true', 'yes', 'on', '1' => true,
                'false', 'no', 'off', '0' => false,
                default => $default,
            };
        }

        return $default;
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function caseString(array $case, int $index, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $case) || $case[$key] === null) {
                continue;
            }

            if (! is_scalar($case[$key])) {
                throw new InvalidArgumentException('test_cases entry '.($index + 1).' field '.$key.' must be a single text value.');
            }

            return (string) $case[$key];
        }

        return '';
    }
}
