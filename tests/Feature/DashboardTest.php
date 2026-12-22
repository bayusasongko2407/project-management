<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_to_work()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('engineering.work'));
    }

    public function test_legacy_workspace_routes_are_removed()
    {
        $this->get('/engineering')->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->get('/engineering')->assertNotFound();
        $this->get('/engineering/projects/1/planning')->assertNotFound();
        $this->get(route('engineering.work'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('engineering/work'));
    }
}
