<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Problem extends Model
{
    use HasFactory;

    public const string INPUT_MODE_STDIN = 'stdin';

    public const string INPUT_MODE_FILE = 'file';

    public const string INPUT_FILE_NAME = 'testdata.in';

    protected $fillable = [
        'title',
        'slug',
        'difficulty',
        'time_limit',
        'memory_limit',
        'description',
        'input_mode',
        'is_visible',
        'created_by',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'time_limit' => 'integer',
        'memory_limit' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Problem $problem) {
            if (empty($problem->slug)) {
                $problem->slug = Str::slug($problem->title);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function testCases()
    {
        return $this->hasMany(TestCase::class)->orderBy('sort_order');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function difficultyColor(): string
    {
        return match ($this->difficulty) {
            'easy' => '#00B8A3',
            'medium' => '#FFA116',
            'hard' => '#FF375F',
            default => '#A1A1AA',
        };
    }

    public function difficultyLabel(): string
    {
        return ucfirst($this->difficulty);
    }

    /**
     * @return list<string>
     */
    public static function inputModes(): array
    {
        return [self::INPUT_MODE_STDIN, self::INPUT_MODE_FILE];
    }

    public function usesFileInput(): bool
    {
        return $this->input_mode === self::INPUT_MODE_FILE;
    }

    public function inputSourceLabel(?string $inputMode = null): string
    {
        $inputMode ??= $this->input_mode;

        return $inputMode === self::INPUT_MODE_FILE ? self::INPUT_FILE_NAME : 'stdin';
    }

    public function inputModeLabel(?string $inputMode = null): string
    {
        $inputMode ??= $this->input_mode;

        return $inputMode === self::INPUT_MODE_FILE
            ? 'FILE ('.self::INPUT_FILE_NAME.')'
            : 'STDIN';
    }

    /**
     * Convert a zero-based problem index into a DOMjudge letter code (A, B, ..., Z, AA).
     */
    public static function letterCode(int $index): string
    {
        $code = '';
        $num = $index;

        do {
            $code = chr(65 + ($num % 26)).$code;
            $num = intdiv($num, 26) - 1;
        } while ($num >= 0);

        return $code;
    }
}
