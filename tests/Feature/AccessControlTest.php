<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTaskBoardData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTaskBoardData;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/tasks')->assertRedirect(route('login'));
        $this->get('/employees')->assertRedirect(route('login'));
    }

    public function test_dashboard_redirects_each_role_to_its_own_dashboard(): void
    {
        [$director, , $head, $employee] = $this->scenario();

        $this->actingAs($director)->get('/dashboard')->assertRedirect(route('director.dashboard'));
        $this->actingAs($head)->get('/dashboard')->assertRedirect(route('head.dashboard'));
        $this->actingAs($employee)->get('/dashboard')->assertRedirect(route('employee.dashboard'));
    }

    public function test_active_user_can_log_in(): void
    {
        $user = $this->makeUser(User::ROLE_DIRECTOR, null, ['email' => 'director@example.test']);

        $this->post('/login', ['email' => 'director@example.test', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->makeUser(User::ROLE_DIRECTOR, null, ['email' => 'inactive@example.test', 'is_active' => false]);

        $this->post('/login', ['email' => 'inactive@example.test', 'password' => 'password123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        [, $department] = $this->scenario();
        $employee = $this->makeUser(User::ROLE_EMPLOYEE, $department, ['is_active' => false]);

        $this->actingAs($employee)->get(route('employee.dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_roles_cannot_open_pages_of_other_roles(): void
    {
        [$director, , $head, $employee] = $this->scenario();

        $this->actingAs($employee)->get('/employees')->assertForbidden();
        $this->actingAs($employee)->get('/reports')->assertForbidden();
        $this->actingAs($employee)->get('/reviews')->assertForbidden();
        $this->actingAs($employee)->get('/tasks/create')->assertForbidden();

        $this->actingAs($head)->get('/employees')->assertForbidden();
        $this->actingAs($head)->get('/reports')->assertForbidden();
        $this->actingAs($head)->get('/projects/create')->assertForbidden();

        $this->actingAs($director)->get('/tasks')->assertForbidden();
        $this->actingAs($director)->get('/board')->assertForbidden();
        $this->actingAs($director)->get('/notifications')->assertForbidden();
    }

    public function test_every_role_can_open_its_main_pages(): void
    {
        [$director, , $head, $employee] = $this->scenario();

        foreach (['/director/dashboard', '/departments', '/employees', '/projects', '/reports'] as $url) {
            $this->actingAs($director)->get($url)->assertOk();
        }

        foreach (['/head/dashboard', '/projects', '/tasks', '/board', '/reviews', '/notifications'] as $url) {
            $this->actingAs($head)->get($url)->assertOk();
        }

        foreach (['/employee/dashboard', '/tasks', '/board', '/notifications'] as $url) {
            $this->actingAs($employee)->get($url)->assertOk();
        }
    }
}