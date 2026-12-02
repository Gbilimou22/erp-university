<?php

namespace App\Services;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AcademicScope
{
    public function isRestricted(User $user): bool
    {
        return ! $user->hasRole('admin')
            && ! $user->hasRole('registrar')
            && ($user->hasRole('faculty_head') || $user->hasRole('department_head'));
    }

    public function departmentIds(User $user): Collection
    {
        if (! $this->isRestricted($user)) {
            return collect();
        }

        $departmentIds = collect();

        if ($user->hasRole('department_head')) {
            $departmentIds = $departmentIds->merge(
                $user->scopeAssignments()
                    ->where('scope_type', 'department')
                    ->pluck('scope_id')
            );
        }

        if ($user->hasRole('faculty_head')) {
            $facultyIds = $user->scopeAssignments()
                ->where('scope_type', 'faculty')
                ->pluck('scope_id');

            $departmentIds = $departmentIds->merge(
                Department::query()->whereIn('faculty_id', $facultyIds)->pluck('id')
            );
        }

        return $departmentIds->unique()->values();
    }

    public function allowsDepartment(User $user, int|string|null $departmentId): bool
    {
        return ! $this->isRestricted($user)
            || ($departmentId !== null && $this->departmentIds($user)->contains(
                fn ($allowedId) => (string) $allowedId === (string) $departmentId
            ));
    }

    public function allowsFaculty(User $user, int|string|null $facultyId): bool
    {
        if (! $this->isRestricted($user)) {
            return true;
        }

        return $facultyId !== null
            && $user->hasRole('faculty_head')
            && $user->scopeAssignments()
                ->where('scope_type', 'faculty')
                ->where('scope_id', $facultyId)
                ->exists();
    }

    public function facultyIds(User $user): Collection
    {
        if (! $this->isRestricted($user)) {
            return collect();
        }

        if ($user->hasRole('faculty_head')) {
            return $user->scopeAssignments()
                ->where('scope_type', 'faculty')
                ->pluck('scope_id');
        }

        return Department::query()
            ->whereIn('id', $this->departmentIds($user))
            ->pluck('faculty_id')
            ->unique()
            ->values();
    }

    public function applyToDepartmentColumn(Builder $query, User $user, string $column = 'department_id'): Builder
    {
        if ($this->isRestricted($user)) {
            $query->whereIn($column, $this->departmentIds($user));
        }

        return $query;
    }

    public function applyToFacultyColumn(Builder $query, User $user, string $column = 'id'): Builder
    {
        if ($this->isRestricted($user)) {
            $query->whereIn($column, $this->facultyIds($user));
        }

        return $query;
    }

    public function applyToDepartmentRelation(Builder $query, User $user, string $relation): Builder
    {
        if ($this->isRestricted($user)) {
            $departmentIds = $this->departmentIds($user);
            $query->whereHas($relation, fn (Builder $departments) => $departments->whereIn('id', $departmentIds));
        }

        return $query;
    }

    public function applyToCourseUnits(Builder $query, User $user): Builder
    {
        if (! $this->isRestricted($user)) {
            return $query;
        }

        return $query->whereIn('faculty_id', $this->facultyIds($user));
    }
}
