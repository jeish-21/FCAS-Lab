<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FacultySchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'faculty_id',
        'schedule_date',
        'day_of_week',
        'time_slot',
        'slot_type',
        'title',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'is_available'  => 'boolean',
        ];
    }
}