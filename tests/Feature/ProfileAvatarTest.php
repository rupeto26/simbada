<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_choose_female_role_avatar(): void
    {
        $user = User::factory()->create([
            'role' => 'pengelola',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_gender' => 'female',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('female', $user->refresh()->avatar_gender);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('icons/roles/pengelola-female.png');
    }

    public function test_profile_rejects_unknown_avatar_gender(): void
    {
        $user = User::factory()->create([
            'role' => 'pengguna',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($user)->from(route('profile.edit'))->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_gender' => 'unknown',
        ])->assertSessionHasErrors('avatar_gender');

        $this->assertSame('male', $user->refresh()->avatar_gender);
    }

    public function test_user_can_change_password_to_one_character(): void
    {
        $user = User::factory()->create([
            'role' => 'pengguna',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_gender' => 'male',
            'password' => '1',
            'password_confirmation' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('1', $user->refresh()->password));
    }
}
