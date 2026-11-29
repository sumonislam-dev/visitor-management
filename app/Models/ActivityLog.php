<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail: who did what, when, and from which IP.
 *
 * Usage in a controller:
 *     $changes = ActivityLog::changes($employee);   // before save()
 *     $employee->save();
 *     ActivityLog::record('employee.updated', "Updated employee {$employee->name}", $employee, ['changes' => $changes]);
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** Readable labels for the action filter and badges. */
    public const ACTIONS = [
        'auth.login'          => 'Signed in',
        'auth.logout'         => 'Signed out',
        'auth.failed'         => 'Failed sign-in',
        'auth.blocked'        => 'Disabled account sign-in',
        'password.changed'    => 'Changed own password',
        'user.created'        => 'User created',
        'user.updated'        => 'User updated',
        'user.password_reset' => 'User password reset',
        'user.enabled'        => 'User enabled',
        'user.disabled'       => 'User disabled',
        'employee.created'    => 'Employee created',
        'employee.updated'    => 'Employee updated',
        'employee.enabled'    => 'Employee enabled',
        'employee.disabled'   => 'Employee disabled',
        'department.created'  => 'Department created',
        'department.updated'  => 'Department updated',
        'department.deleted'  => 'Department deleted',
        'visitor.created'     => 'Visitor added (admin form)',
        'visitor.checked_out' => 'Visitor checked out',
        'guest.checked_out'   => 'Guest checked out',
    ];

    /** Never copied into a log entry. */
    private const IGNORED_FIELDS = ['password', 'remember_token', 'created_at', 'updated_at'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, string $description, ?Model $subject = null, array $properties = []): self
    {
        return static::create([
            'user_id'      => auth()->id(),
            'action'       => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id'   => $subject?->getKey(),
            'description'  => mb_substr($description, 0, 255),
            'properties'   => $properties ?: null,
            'ip_address'   => request()?->ip(),
        ]);
    }

    /**
     * Unsaved changes on a model as ['field' => ['old' => ..., 'new' => ...]].
     * Call it after setting the new values and before save().
     */
    public static function changes(Model $model): array
    {
        $changes = [];
        foreach ($model->getDirty() as $field => $new) {
            if (in_array($field, self::IGNORED_FIELDS, true) || in_array($field, $model->getHidden(), true)) {
                continue;
            }
            $changes[$field] = ['old' => $model->getOriginal($field), 'new' => $new];
        }

        return $changes;
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    /** AdminBSB label colour for the action badge. */
    public function getActionColorAttribute(): string
    {
        return match (true) {
            in_array($this->action, ['auth.failed', 'auth.blocked'], true) => 'bg-red',
            str_ends_with($this->action, '.disabled'),
            str_ends_with($this->action, '.deleted')                       => 'bg-orange',
            str_ends_with($this->action, '.created'),
            str_ends_with($this->action, '.enabled')                       => 'bg-green',
            str_starts_with($this->action, 'auth.')                        => 'bg-grey',
            default                                                        => 'bg-blue',
        };
    }
}
