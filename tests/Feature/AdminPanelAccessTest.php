<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_panel_and_registration_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/geo/terminals')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_employee_cannot_access_the_panel(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get('/admin')->assertForbidden();
    }
}
