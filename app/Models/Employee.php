<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Job data of an employee account (staff or external partner). */
class Employee extends Model
{
    /** Mock EMP_STATUS (owner 19/11/2026: only these four for now) and EMP_TYPES. */
    public const STATUSES = ['Permanent', 'Probation', 'Internship', 'Contract'];

    public const STATUS_TONE = ['Permanent' => 'c-green', 'Probation' => 'c-amber', 'Internship' => 'c-violet', 'Contract' => 'c-gray'];

    public const TYPES = ['Permanent', 'Contract', 'Internship'];

    protected $fillable = ['user_id', 'staff_no', 'display_name', 'position', 'level', 'department_id', 'reports_to_id', 'employment_type', 'status', 'joined_on', 'job_description', 'is_partner', 'company'];

    protected function casts(): array
    {
        return ['is_partner' => 'boolean', 'joined_on' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** Direct superior (a user). */
    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reports_to_id');
    }
}
