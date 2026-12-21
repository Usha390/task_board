<?php

namespace Tests\Feature;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTaskBoardData;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTaskBoardData;

    public function test_head_can_create_and_assign_a_task(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->actingAs($head)->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Design Poster',
            'description' => 'Poster for the campaign',
            'assignee_id' => $employee->id,
            'priority' => 'high',
            'deadline' => today()->addDays(5)->toDateString(),
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'title' => 'Design Poster',
            'assignee_id' => $employee->id,
            'status' => 'todo',
        ]);

        $this->assertCount(1, $employee->fresh()->notifications);
    }

    public function test_head_cannot_assign_a_task_to_another_department(): void
    {
        [, , $head, , $project] = $this->scenario();
        $outsider = $this->makeUser(User::ROLE_EMPLOYEE, $this->makeDepartment('HR'));

        $this->actingAs($head)->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Design Poster',
            'assignee_id' => $outsider->id,
            'priority' => 'medium',
            'deadline' => today()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('assignee_id');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_new_task_deadline_cannot_be_in_the_past(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->actingAs($head)->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Design Poster',
            'assignee_id' => $employee->id,
            'priority' => 'medium',
            'deadline' => today()->subDay()->toDateString(),
        ])->assertSessionHasErrors('deadline');
    }

    public function test_employee_can_drag_a_task_between_todo_and_in_progress(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        $this->actingAs($employee)
            ->patchJson(route('board.move', $task), ['status' => 'in_progress'])
            ->assertOk();

        $this->assertSame('in_progress', $task->fresh()->status);

        $this->actingAs($employee)
            ->patchJson(route('board.move', $task), ['status' => 'todo'])
            ->assertOk();

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_employee_cannot_drag_a_task_to_review_or_done(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        foreach (['review', 'done'] as $status) {
            $this->actingAs($employee)
                ->patchJson(route('board.move', $task), ['status' => $status])
                ->assertStatus(422);
        }

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_employee_cannot_move_someone_elses_task(): void
    {
        [, $department, $head, $employee, $project] = $this->scenario();
        $colleague = $this->makeUser(User::ROLE_EMPLOYEE, $department);
        $task = $this->makeTask($project, $colleague, $head);

        $this->actingAs($employee)
            ->patchJson(route('board.move', $task), ['status' => 'in_progress'])
            ->assertForbidden();
    }

    public function test_employee_cannot_open_another_employees_task(): void
    {
        [, $department, $head, $employee, $project] = $this->scenario();
        $colleague = $this->makeUser(User::ROLE_EMPLOYEE, $department);
        $task = $this->makeTask($project, $colleague, $head);

        $this->actingAs($employee)->get(route('tasks.show', $task))->assertForbidden();
    }

    public function test_submission_needs_a_completion_note(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        $this->actingAs($employee)
            ->post(route('tasks.submit', $task), ['submission_note' => ''])
            ->assertSessionHasErrors('submission_note');

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_employee_submits_work_and_the_head_is_notified(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        $this->actingAs($employee)
            ->post(route('tasks.submit', $task), ['submission_note' => 'All done'])
            ->assertRedirect(route('tasks.show', $task));

        $this->assertSame('review', $task->fresh()->status);
        $this->assertCount(1, $head->fresh()->notifications);
    }

    public function test_employee_can_attach_a_file_and_only_the_right_people_can_download_it(): void
    {
        Storage::fake('local');

        [, $department, $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        $this->actingAs($employee)->post(route('tasks.submit', $task), [
            'submission_note' => 'Poster is attached',
            'submission_file' => UploadedFile::fake()->create('poster.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $task->refresh();

        $this->assertNotNull($task->submission_file);
        Storage::disk('local')->assertExists($task->submission_file);

        $this->actingAs($head)->get(route('tasks.file', $task))->assertOk();
        $this->actingAs($employee)->get(route('tasks.file', $task))->assertOk();

        $outsider = $this->makeUser(User::ROLE_EMPLOYEE, $department);
        $this->actingAs($outsider)->get(route('tasks.file', $task))->assertForbidden();
    }

    public function test_head_can_request_corrections_and_the_employee_is_notified(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head, [
            'status' => Task::STATUS_REVIEW,
            'submission_note' => 'Done',
            'submitted_at' => now(),
            'submitted_by' => $employee->id,
        ]);

        $this->actingAs($head)
            ->post(route('tasks.corrections', $task), ['feedback' => ''])
            ->assertSessionHasErrors('feedback');

        $this->assertSame('review', $task->fresh()->status);

        $this->actingAs($head)
            ->post(route('tasks.corrections', $task), ['feedback' => 'Make the logo bigger'])
            ->assertRedirect(route('reviews.index'));

        $task->refresh();

        $this->assertSame('in_progress', $task->status);
        $this->assertSame('Make the logo bigger', $task->feedback);
        $this->assertCount(1, $employee->fresh()->notifications);
    }

    public function test_approving_the_last_task_completes_the_project(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $first = $this->makeTask($project, $employee, $head, ['status' => Task::STATUS_REVIEW, 'title' => 'First']);
        $second = $this->makeTask($project, $employee, $head, ['status' => Task::STATUS_REVIEW, 'title' => 'Second']);

        $this->actingAs($head)->post(route('tasks.approve', $first))->assertRedirect(route('reviews.index'));

        $this->assertSame('done', $first->fresh()->status);
        $this->assertSame('active', $project->fresh()->status);

        $this->actingAs($head)->post(route('tasks.approve', $second));

        $this->assertSame('completed', $project->fresh()->status);
    }

    public function test_only_tasks_in_review_can_be_approved(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head);

        $this->actingAs($head)
            ->post(route('tasks.approve', $task))
            ->assertRedirect(route('tasks.show', $task))
            ->assertSessionHas('error');

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_done_tasks_cannot_be_edited_or_deleted(): void
    {
        [, , $head, $employee, $project] = $this->scenario();
        $task = $this->makeTask($project, $employee, $head, ['status' => Task::STATUS_DONE]);

        $this->actingAs($head)->get(route('tasks.edit', $task))->assertRedirect(route('tasks.show', $task));

        $this->actingAs($head)->delete(route('tasks.destroy', $task))->assertSessionHas('error');

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }



        public function test_task_deadline_cannot_be_later_than_the_project_deadline(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $payload = [
            'project_id' => $project->id,
            'title' => 'Last minute task',
            'assignee_id' => $employee->id,
            'priority' => 'medium',
        ];

        $this->actingAs($head)
            ->post(route('tasks.store'), $payload + ['deadline' => $project->deadline->copy()->addDay()->toDateString()])
            ->assertSessionHasErrors('deadline');

        $this->assertDatabaseCount('tasks', 0);

        // Project er deadline er dine-i deya jay
        $this->actingAs($head)
            ->post(route('tasks.store'), $payload + ['deadline' => $project->deadline->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tasks', 1);
    }

        public function test_adding_a_task_reopens_a_completed_project(): void
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->makeTask($project, $employee, $head, ['status' => Task::STATUS_DONE, 'title' => 'Old task']);
        $project->update(['status' => Project::STATUS_COMPLETED]);

        $this->actingAs($head)->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Follow-up task',
            'assignee_id' => $employee->id,
            'priority' => 'medium',
            'deadline' => today()->addDays(5)->toDateString(),
        ])->assertRedirect(route('tasks.index'))->assertSessionHas('success');

        $this->assertSame('active', $project->fresh()->status);
    }
}