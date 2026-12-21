<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkloadFlag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTaskBoardData;
use Tests\TestCase;

class RulesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTaskBoardData;

    // Prottek $days er jonno ekta pending task (aaj theke koyodin por deadline)
    private function tasksDueIn(Project $project, User $employee, User $head, array $days): void
    {
        foreach ($days as $index => $day) {
            $this->makeTask($project, $employee, $head, [
                'title' => 'Task ' . ($index + 1),
                'deadline' => today()->addDays($day)->toDateString(),
            ]);
        }
    }

    private function flagOf(User $user): WorkloadFlag
    {
        return WorkloadFlag::where('user_id', $user->id)->firstOrFail();
    }

    // ---------- Overdue ----------

    public function test_overdue_rule(): void
    {
        $late = new Task(['status' => Task::STATUS_IN_PROGRESS, 'deadline' => today()->subDay()]);
        $dueToday = new Task(['status' => Task::STATUS_TODO, 'deadline' => today()]);
        $doneLate = new Task(['status' => Task::STATUS_DONE, 'deadline' => today()->subDays(3)]);
        $reviewLate = new Task(['status' => Task::STATUS_REVIEW, 'deadline' => today()->subDay()]);

        $this->assertTrue($late->isOverdue());
        $this->assertFalse($dueToday->isOverdue());
        $this->assertFalse($doneLate->isOverdue());
        $this->assertTrue($reviewLate->isOverdue());
        $this->assertSame(1, $late->daysOverdue());
    }

    public function test_overdue_scope_counts_only_unapproved_late_tasks(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->makeTask($project, $employee, $head, ['deadline' => today()->subDay()->toDateString()]);
        $this->makeTask($project, $employee, $head, ['deadline' => today()->subDay()->toDateString(), 'status' => Task::STATUS_DONE]);
        $this->makeTask($project, $employee, $head, ['deadline' => today()->addDay()->toDateString()]);

        $this->assertSame(1, Task::overdue()->count());
    }

    // ---------- Burnout Detector ----------

    public function test_five_pending_and_three_due_soon_flags_the_employee(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->tasksDueIn($project, $employee, $head, [1, 2, 3, 10, 11]);

        $flag = $this->flagOf($employee);

        $this->assertTrue($flag->is_at_risk);
        $this->assertEquals(5, $flag->pending_count);
        $this->assertEquals(3, $flag->due_soon_count);
    }

    public function test_four_pending_tasks_are_not_enough(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->tasksDueIn($project, $employee, $head, [1, 2, 3, 10]);

        $this->assertFalse($this->flagOf($employee)->is_at_risk);
    }

    public function test_two_due_soon_tasks_are_not_enough(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->tasksDueIn($project, $employee, $head, [1, 2, 10, 11, 12]);

        $this->assertFalse($this->flagOf($employee)->is_at_risk);
    }

    public function test_day_three_counts_as_due_soon_but_day_four_does_not(): void
    {
        [, $department, $head, $employee, $project] = $this->scenario();
        $colleague = $this->makeUser(User::ROLE_EMPLOYEE, $department);

        $this->tasksDueIn($project, $employee, $head, [3, 3, 3, 20, 20]);
        $this->tasksDueIn($project, $colleague, $head, [4, 4, 4, 20, 20]);

        $this->assertTrue($this->flagOf($employee)->is_at_risk);
        $this->assertFalse($this->flagOf($colleague)->is_at_risk);
    }

    public function test_flag_clears_when_tasks_move_to_review(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->tasksDueIn($project, $employee, $head, [1, 2, 3, 10, 11]);
        $this->assertTrue($this->flagOf($employee)->is_at_risk);

        // Review te thaka task pending na
        Task::where('title', 'Task 1')->firstOrFail()->update(['status' => Task::STATUS_REVIEW]);

        $flag = $this->flagOf($employee);

        $this->assertFalse($flag->is_at_risk);
        $this->assertEquals(4, $flag->pending_count);
    }

    public function test_reassigning_a_task_clears_the_flag_of_the_first_employee(): void
    {
        [, $department, $head, $employee, $project] = $this->scenario();
        $colleague = $this->makeUser(User::ROLE_EMPLOYEE, $department);

        $this->tasksDueIn($project, $employee, $head, [1, 2, 3, 10, 11]);
        $this->assertTrue($this->flagOf($employee)->is_at_risk);

        Task::where('title', 'Task 1')->firstOrFail()->update(['assignee_id' => $colleague->id]);

        $this->assertFalse($this->flagOf($employee)->is_at_risk);
        $this->assertEquals(1, $this->flagOf($colleague)->pending_count);
    }

    // ---------- Delete rules ----------

    public function test_project_with_an_approved_task_cannot_be_deleted(): void
    {
        [$director, , $head, $employee, $project] = $this->scenario();
        $this->makeTask($project, $employee, $head, ['status' => Task::STATUS_DONE]);

        $this->actingAs($director)->delete(route('projects.destroy', $project))->assertSessionHas('error');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_project_without_approved_tasks_is_deleted_with_its_tasks(): void
    {
        [$director, , $head, $employee, $project] = $this->scenario();
        $this->makeTask($project, $employee, $head);

        $this->actingAs($director)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_department_with_projects_cannot_be_deleted(): void
    {
        [$director, $department] = $this->scenario();

        $this->actingAs($director)->delete(route('departments.destroy', $department))->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_deleting_a_department_unassigns_people_and_demotes_the_head(): void
    {
        $director = $this->makeUser(User::ROLE_DIRECTOR);
        [$department, $head] = $this->makeDepartmentWithHead('Temp');
        $employee = $this->makeUser(User::ROLE_EMPLOYEE, $department);

        $this->actingAs($director)
            ->delete(route('departments.destroy', $department))
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);

        $head->refresh();
        $employee->refresh();

        $this->assertSame('employee', $head->role);
        $this->assertNull($head->department_id);
        $this->assertNull($employee->department_id);
    }

    // ---------- Employees and Heads ----------

    public function test_appointing_a_new_head_demotes_the_old_head(): void
    {
        [$director, $department, $oldHead, $employee] = $this->scenario();

        $this->actingAs($director)->post(route('employees.appoint-head', $employee));

        $this->assertSame($employee->id, $department->fresh()->head_id);
        $this->assertSame('head', $employee->fresh()->role);
        $this->assertSame('employee', $oldHead->fresh()->role);
    }

    public function test_a_head_cannot_be_deactivated_directly(): void
    {
        [$director, , $head] = $this->scenario();

        $this->actingAs($director)->patch(route('employees.status', $head))->assertSessionHas('error');

        $this->assertTrue($head->fresh()->is_active);
    }

    public function test_a_project_needs_a_department_that_has_a_head(): void
    {
        $director = $this->makeUser(User::ROLE_DIRECTOR);
        $department = $this->makeDepartment('No Head Yet');

        $this->actingAs($director)->post(route('projects.store'), [
            'title' => 'Training',
            'department_id' => $department->id,
            'deadline' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('department_id');

        $this->assertDatabaseCount('projects', 0);
    }


        public function test_project_deadline_cannot_be_earlier_than_its_latest_task(): void
    {
        [$director, , $head, $employee, $project] = $this->scenario();
        $this->makeTask($project, $employee, $head, ['deadline' => today()->addDays(20)->toDateString()]);

        $this->actingAs($director)->put(route('projects.update', $project), [
            'title' => $project->title,
            'deadline' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('deadline');
    }

        public function test_director_can_filter_employees_and_projects_by_department(): void
    {
        [$director, $department, , $employee] = $this->scenario();

        $hr = $this->makeDepartment('HR');
        $this->makeUser(User::ROLE_EMPLOYEE, $hr, ['name' => 'Outsider Person']);
        $this->makeProject($hr, $director, ['title' => 'HR Hiring Drive']);

        // Default: shob department
        $this->actingAs($director)->get(route('employees.index'))
            ->assertOk()->assertSee($employee->name)->assertSee('Outsider Person');
        $this->actingAs($director)->get(route('projects.index'))
            ->assertOk()->assertSee('Website Redesign')->assertSee('HR Hiring Drive');

        // Specific department
        $this->actingAs($director)->get(route('employees.index', ['department' => $department->id]))
            ->assertOk()->assertSee($employee->name)->assertDontSee('Outsider Person');
        $this->actingAs($director)->get(route('projects.index', ['department' => $department->id]))
            ->assertOk()->assertSee('Website Redesign')->assertDontSee('HR Hiring Drive');
    }

    public function test_head_cannot_use_the_department_filter_to_see_other_departments(): void
    {
        [$director, , $head] = $this->scenario();

        $hr = $this->makeDepartment('HR');
        $this->makeProject($hr, $director, ['title' => 'HR Hiring Drive']);

        $this->actingAs($head)->get(route('projects.index', ['department' => $hr->id]))
            ->assertOk()->assertDontSee('HR Hiring Drive');
    }
}