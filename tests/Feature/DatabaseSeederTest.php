<?php

namespace Tests\Feature;

use App\Models\DispensationType;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_all_roles_including_guru_piket_and_is_idempotent(): void
    {
        $this->seed();
        $teacherUser = User::where('username', 'guru2')->firstOrFail();
        $teacherId = Teacher::where('user_id', $teacherUser->id)->value('id');

        $this->seed();

        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'name' => 'Tata Usaha',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'piket',
            'email' => 'piket@sekolah.test',
            'role' => User::ROLE_GURU_PIKET,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $teacherUser->id,
            'username' => 'guru2',
            'email' => 'guru2@sekolah.test',
            'role' => User::ROLE_GURU,
        ]);
        $this->assertSame(1, Teacher::where('user_id', $teacherUser->id)->count());
        $this->assertSame($teacherId, Teacher::where('user_id', $teacherUser->id)->value('id'));
        $this->assertTrue(DispensationType::where('category', DispensationType::CATEGORY_TEACHER)->exists());
    }
}
