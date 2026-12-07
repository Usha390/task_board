<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTaskBoardData;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTaskBoardData;

    private function assignTask(): array
    {
        [, , $head, $employee, $project] = $this->scenario();

        $this->actingAs($head)->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Design Poster',
            'assignee_id' => $employee->id,
            'priority' => 'high',
            'deadline' => today()->addDays(5)->toDateString(),
        ]);

        return [$employee, Task::firstOrFail()];
    }

    public function test_assigning_a_task_notifies_the_employee(): void
    {
        [$employee] = $this->assignTask();

        $this->assertSame(1, $employee->unreadNotifications()->count());
    }

    public function test_viewing_the_notifications_page_marks_them_as_read(): void
    {
        [$employee] = $this->assignTask();

        $this->actingAs($employee)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee("New task assigned to you: 'Design Poster'");

        $this->assertSame(0, $employee->unreadNotifications()->count());
    }

    public function test_opening_the_task_marks_its_notification_as_read(): void
    {
        [$employee, $task] = $this->assignTask();

        $this->actingAs($employee)->get(route('tasks.show', $task))->assertOk();

        $this->assertSame(0, $employee->unreadNotifications()->count());
    }

    public function test_clicking_a_notification_opens_its_task(): void
    {
        [$employee, $task] = $this->assignTask();
        $notification = $employee->notifications()->firstOrFail();

        $this->actingAs($employee)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('tasks.show', $task));
    }
}