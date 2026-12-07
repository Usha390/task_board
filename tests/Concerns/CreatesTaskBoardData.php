<?php

namespace Tests\Concerns;

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

// Test er jonno chhoto helper, shudhu test-er temporary database e kaj kore
trait CreatesTaskBoardData
{
    protected function makeDepartment(string $name = 'Marketing'): Department
    {
        return Department::create(['name' => $name]);
    }

    protected function makeUser(string $role, ?Department $department = null, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role) . ' ' . Str::random(4),
            'email' => Str::random(8) . '@example.test',
            'password' => 'password123',
            'role' => $role,
            'department_id' => $department?->id,
            'is_active' => true,
        ], $attributes));
    }

    // Head ache emon department: [department, head]
    protected function makeDepartmentWithHead(string $name = 'Marketing'): array
    {
        $department = $this->makeDepartment($name);
        $head = $this->makeUser(User::ROLE_HEAD, $department);
        $department->update(['head_id' => $head->id]);

        return [$department, $head];
    }

    protected function makeProject(Department $department, User $director, array $attributes = []): Project
    {
        return Project::create(array_merge([
            'title' => 'Website Redesign',
            'department_id' => $department->id,
            'created_by' => $director->id,
            'deadline' => today()->addDays(30)->toDateString(),
            'status' => Project::STATUS_ACTIVE,
        ], $attributes));
    }

    protected function makeTask(Project $project, User $employee, User $head, array $attributes = []): Task
    {
        return Task::create(array_merge([
            'project_id' => $project->id,
            'title' => 'Prepare report',
            'assignee_id' => $employee->id,
            'created_by' => $head->id,
            'priority' => Task::PRIORITY_MEDIUM,
            'deadline' => today()->addDays(10)->toDateString(),
            'status' => Task::STATUS_TODO,
        ], $attributes));
    }

    // [director, department, head, employee, project]
    protected function scenario(): array
    {
        [$department, $head] = $this->makeDepartmentWithHead();
        $director = $this->makeUser(User::ROLE_DIRECTOR);
        $employee = $this->makeUser(User::ROLE_EMPLOYEE, $department);
        $project = $this->makeProject($department, $director);

        return [$director, $department, $head, $employee, $project];
    }
}