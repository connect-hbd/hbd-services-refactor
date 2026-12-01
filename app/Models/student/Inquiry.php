<?php

namespace App\Models\student;

use App\Models\Event;
use App\Models\hrm\Employee;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'student_id',
        'form_type',
        'source',
        'employee_id',
        'event_id',
        'service',
        'appointment_date',
        'appointment_time',
        'timezone',
        'message',
        'notes',
        'consent_at',
        'form_data',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'appointment_time' => 'datetime:H:i:s',
            'consent_at' => 'datetime',
            'form_data' => 'array',
        ];
    }

    // Related User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Related Student
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Assigned Employee
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    // Related Event
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
