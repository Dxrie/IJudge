<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Problem extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'difficulty',
        'time_limit',
        'memory_limit',
        'description',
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
