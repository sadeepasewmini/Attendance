<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_view_shifts_index_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
