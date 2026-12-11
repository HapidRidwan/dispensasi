<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_class_name_major_and_academic_year(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create([
            'name' => 'XII RPL 1',
            'grade' => 'XII',
            'major' => 'RPL',
            'academic_year' => '2025/2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('edit-class-'.$class->id)
            ->assertSee('DKV')
            ->assertSee('RPL')
            ->assertDontSee('TKJ');

        $this->actingAs($admin)
            ->put(route('admin.classes.update', $class), [
                'name' => 'XII-RPL2',
                'grade' => 'XII',
                'major' => 'DKV',
                'academic_year' => '2026/2027',
                '_class_id' => $class->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Kelas diperbarui.');

        $this->assertDatabaseHas('classes', [
            'id' => $class->id,
            'name' => 'XII-RPL2',
            'major' => 'DKV',
            'academic_year' => '2026/2027',
        ]);
    }

    public function test_admin_cannot_create_a_class_with_an_unsupported_major(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.classes.store'), [
                'name' => 'XII TKJ 2',
                'grade' => 'XII',
                'major' => 'TKJ',
                'academic_year' => '2026/2027',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['major' => 'Jurusan harus DKV atau RPL.']);

        $this->assertDatabaseMissing('classes', ['name' => 'XII TKJ 2']);
    }

    public function test_admin_cannot_update_a_class_with_an_unsupported_major(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create([
            'name' => 'XII-RPL2',
            'grade' => 'XII',
            'major' => 'RPL',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.classes.update', $class), [
                'name' => 'XII-RPL2',
                'grade' => 'XII',
                'major' => 'TKJ',
                'academic_year' => '2026/2027',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['major' => 'Jurusan harus DKV atau RPL.']);

        $this->assertDatabaseHas('classes', [
            'id' => $class->id,
            'major' => 'RPL',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'two_factor_secret' => 'test-secret',
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
