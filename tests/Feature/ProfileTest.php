<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTaskBoardData;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTaskBoardData;

    public function test_guests_cannot_open_the_profile_page(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_every_role_can_open_the_profile_page(): void
    {
        [$director, , $head, $employee] = $this->scenario();

        foreach ([$director, $head, $employee] as $user) {
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee($user->email);
        }
    }

    public function test_password_change_needs_the_correct_current_password(): void
    {
        $user = $this->makeUser(User::ROLE_EMPLOYEE);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_user_can_change_the_password(): void
    {
        $user = $this->makeUser(User::ROLE_EMPLOYEE);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }

    public function test_new_password_must_be_different_and_confirmed(): void
    {
        $user = $this->makeUser(User::ROLE_EMPLOYEE);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'newpassword1',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }
}