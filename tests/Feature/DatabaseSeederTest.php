<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_one_test_account_per_role_and_at_least_thirty_sales(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(3, User::count());
        $this->assertDatabaseHas('users', ['email' => 'admin@tokomasadil.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'kasir@tokomasadil.com', 'role' => 'kasir']);
        $this->assertDatabaseHas('users', ['email' => 'kurir@tokomasadil.com', 'role' => 'kurir']);
        $this->assertGreaterThanOrEqual(30, Sale::count());
    }
}
