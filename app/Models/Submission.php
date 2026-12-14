<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'problem_id',
        'language',
        'code',
        'status',
        'runtime_ms',
        'memory_kb',
        'output',
        'error_message',
        'debug_results',
        'judged_at',
    ];

    protected $hidden = [
        'debug_results',
    ];

    protected $casts = [
        'debug_results' => 'array',
        'judged_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function problem()
    {
        return $this->belongsTo(Problem::class);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'AC' => '#22C55E',
            'WA' => '#EF4444',
            'TLE' => '#F59E0B',
            'MLE' => '#F97316',
            'RTE' => '#EC4899',
            'CE' => '#A1A1AA',
            'Pending', 'Judging' => '#FF6B00',
            default => '#A1A1AA',
        };
    }

    public function statusBg(): string
    {
        return match ($this->status) {
            'AC' => 'rgba(34, 197, 94, 0.12)',
            'WA' => 'rgba(239, 68, 68, 0.12)',
            'TLE' => 'rgba(245, 158, 11, 0.12)',
            'MLE' => 'rgba(249, 115, 22, 0.12)',
            'RTE' => 'rgba(236, 72, 153, 0.12)',
            'CE' => 'rgba(161, 161, 170, 0.12)',
            'Pending', 'Judging' => 'rgba(255, 107, 0, 0.12)',
            default => 'rgba(161, 161, 170, 0.12)',
        };
    }
}
