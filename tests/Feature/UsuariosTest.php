<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::create(['name' => 'Administrator']);
        Role::create(['name' => 'Editor']);

        return tap(User::factory()->create())->assignRole('Administrator');
    }

    public function test_el_formulario_de_edicion_carga_el_usuario(): void
    {
        $admin = $this->admin();
        $otro = tap(User::factory()->create(['name' => 'Ana Pérez']))->assignRole('Editor');

        $this->actingAs($admin)->get(route('usuarios.edit', $otro))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee(route('usuarios.update', $otro), false);
    }

    public function test_actualiza_el_usuario_existente(): void
    {
        $admin = $this->admin();
        $otro = tap(User::factory()->create())->assignRole('Editor');

        $this->actingAs($admin)->put(route('usuarios.update', $otro), [
            'name' => 'Nombre nuevo',
            'email' => 'nuevo@example.com',
            'role' => 'Administrator',
        ])->assertRedirect(route('usuarios.index'));

        $otro->refresh();
        $this->assertSame('Nombre nuevo', $otro->name);
        $this->assertTrue($otro->hasRole('Administrator'));
        $this->assertSame(2, User::count());
    }

    public function test_elimina_el_usuario(): void
    {
        $admin = $this->admin();
        $otro = User::factory()->create();

        $this->actingAs($admin)->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'));

        $this->assertModelMissing($otro);
    }
}
