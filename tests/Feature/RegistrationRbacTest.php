<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_pengelola_with_hashed_password(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Pengelola Registrasi',
            'email' => 'pengelola.baru@smartpju.id',
            'role' => UserRole::Pengelola->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'pengelola.baru@smartpju.id')->firstOrFail();

        $this->assertSame('Pengelola Registrasi', $user->name);
        $this->assertSame(UserRole::Pengelola, $user->role);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_user_can_register_as_teknisi_with_hashed_password(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Teknisi Registrasi',
            'email' => 'teknisi.baru@smartpju.id',
            'role' => UserRole::Teknisi->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'teknisi.baru@smartpju.id')->firstOrFail();

        $this->assertSame('Teknisi Registrasi', $user->name);
        $this->assertSame(UserRole::Teknisi, $user->role);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_registration_fails_when_email_is_duplicate(): void
    {
        User::factory()->create([
            'email' => 'duplikat@smartpju.id',
        ]);

        $response = $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'User Duplikat',
            'email' => 'duplikat@smartpju.id',
            'role' => UserRole::Teknisi->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_fails_when_required_fields_or_password_are_invalid(): void
    {
        $emptyResponse = $this->from(route('register'))->post(route('register.submit'), []);

        $emptyResponse->assertRedirect(route('register'));
        $emptyResponse->assertSessionHasErrors(['name', 'email', 'role', 'password']);

        $mismatchResponse = $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'User Invalid',
            'email' => 'invalid@smartpju.id',
            'role' => UserRole::Pengelola->value,
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $mismatchResponse->assertRedirect(route('register'));
        $mismatchResponse->assertSessionHasErrors(['password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_manipulated_or_invalid_role(): void
    {
        foreach (['admin', 'superadmin', 'root'] as $invalidRole) {
            $response = $this->from(route('register'))->post(route('register.submit'), [
                'name' => 'User Manipulasi',
                'email' => "manipulasi.{$invalidRole}@smartpju.id",
                'role' => $invalidRole,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            $response->assertRedirect(route('register'));
            $response->assertSessionHasErrors(['role']);
            $this->assertGuest();
            $this->assertDatabaseMissing('users', [
                'email' => "manipulasi.{$invalidRole}@smartpju.id",
            ]);
        }
    }

    public function test_newly_registered_teknisi_has_teknisi_access_and_is_forbidden_from_pengelola_routes(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Teknisi RBAC',
            'email' => 'teknisi.rbac@smartpju.id',
            'role' => UserRole::Teknisi->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('fault-tickets.index'))->assertOk();
        $this->get(route('fault-notifications.index'))->assertOk();

        $this->get(route('energy-recaps.index'))->assertForbidden();
        $this->post(route('lamps.store'), [
            'lamp_code' => 'PJU-RBAC-01',
            'name' => 'Tiang Uji RBAC',
            'location' => 'Bandung',
            'latitude' => -6.97,
            'longitude' => 107.63,
            'controller_device_id' => 'CTRL-RBAC-01',
        ])->assertForbidden();
    }

    public function test_newly_registered_pengelola_has_pengelola_access_and_is_forbidden_from_teknisi_routes(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Pengelola RBAC',
            'email' => 'pengelola.rbac@smartpju.id',
            'role' => UserRole::Pengelola->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('energy-recaps.index'))->assertOk();
        $this->post(route('lamps.store'), [
            'lamp_code' => 'PJU-RBAC-02',
            'name' => 'Tiang Uji Pengelola',
            'location' => 'Bandung',
            'latitude' => -6.97,
            'longitude' => 107.63,
            'controller_device_id' => 'CTRL-RBAC-02',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('fault-tickets.index'))->assertForbidden();
        $this->get(route('fault-notifications.index'))->assertForbidden();
    }
}
