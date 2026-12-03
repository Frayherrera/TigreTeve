<?php

namespace Tests\Feature;

use App\Models\Noticia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermisosNoticiasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permisos = ['crear noticias', 'editar noticias', 'eliminar noticias', 'ver noticias'];
        foreach ($permisos as $permiso) {
            Permission::create(['name' => $permiso]);
        }
        Role::create(['name' => 'Administrator'])->givePermissionTo($permisos);
        Role::create(['name' => 'Editor'])->givePermissionTo(['crear noticias', 'editar noticias', 'ver noticias']);
        Role::create(['name' => 'Reportero'])->givePermissionTo(['crear noticias', 'ver noticias']);
        Role::create(['name' => 'Lector'])->givePermissionTo(['ver noticias']);
    }

    private function usuario(string $rol): User
    {
        return tap(User::factory()->create())->assignRole($rol);
    }

    private function noticia(User $autor, string $titulo = 'Nota', string $estado = 'borrador'): Noticia
    {
        return Noticia::create([
            'user_id' => $autor->id,
            'titulo' => $titulo,
            'slug' => str($titulo)->slug().'-'.$autor->id,
            'cuerpo' => 'Texto',
            'estado' => $estado,
        ]);
    }

    private function datos(Noticia $noticia): array
    {
        return ['titulo' => 'Titular corregido', 'cuerpo' => 'Texto nuevo', 'estado' => $noticia->estado];
    }

    public function test_un_visitante_no_puede_abrir_el_formulario_de_edicion(): void
    {
        $noticia = $this->noticia($this->usuario('Administrator'), 'Borrador secreto');

        $this->get(route('noticias.edit', $noticia))->assertRedirect(route('login'));
        $this->get(route('noticias.create'))->assertRedirect(route('login'));
    }

    public function test_un_lector_no_puede_editar(): void
    {
        $noticia = $this->noticia($this->usuario('Administrator'));

        $this->actingAs($this->usuario('Lector'))->get(route('noticias.edit', $noticia))->assertForbidden();
        $this->actingAs($this->usuario('Lector'))->get(route('noticias.index'))->assertForbidden();
    }

    public function test_el_editor_ve_el_panel_y_edita_noticias_ajenas(): void
    {
        $editor = $this->usuario('Editor');
        $ajena = $this->noticia($this->usuario('Reportero'), 'Nota del reportero');

        $this->actingAs($editor)->get(route('noticias.index'))->assertOk()->assertSee('Nota del reportero');
        $this->actingAs($editor)->get(route('noticias.edit', $ajena))->assertOk();
        $this->actingAs($editor)->put(route('noticias.update', $ajena), $this->datos($ajena))
            ->assertRedirect(route('noticias.index'));

        $this->assertSame('Titular corregido', $ajena->fresh()->titulo);
    }

    public function test_el_reportero_ve_y_edita_solo_sus_noticias(): void
    {
        $reportero = $this->usuario('Reportero');
        $propia = $this->noticia($reportero, 'Mi nota');
        $ajena = $this->noticia($this->usuario('Editor'), 'Nota ajena');

        $this->actingAs($reportero)->get(route('noticias.index'))
            ->assertOk()
            ->assertSee('Mi nota')
            ->assertDontSee('Nota ajena');

        $this->actingAs($reportero)->get(route('noticias.edit', $propia))->assertOk();
        $this->actingAs($reportero)->put(route('noticias.update', $propia), $this->datos($propia))
            ->assertRedirect(route('noticias.index'));
        $this->assertSame('Titular corregido', $propia->fresh()->titulo);

        $this->actingAs($reportero)->get(route('noticias.edit', $ajena))->assertForbidden();
        $this->actingAs($reportero)->put(route('noticias.update', $ajena), $this->datos($ajena))->assertForbidden();
        $this->assertSame('Nota ajena', $ajena->fresh()->titulo);
    }

    public function test_solo_el_administrador_elimina(): void
    {
        $noticia = $this->noticia($this->usuario('Editor'));

        $this->actingAs($this->usuario('Editor'))->delete(route('noticias.destroy', $noticia))->assertForbidden();
        $this->actingAs($this->usuario('Administrator'))->delete(route('noticias.destroy', $noticia))
            ->assertRedirect(route('noticias.index'));
        $this->assertModelMissing($noticia);
    }

    public function test_la_noticia_publica_sigue_abierta_a_visitantes(): void
    {
        $noticia = $this->noticia($this->usuario('Administrator'), 'Nota publica', 'publicada');

        $this->get(route('noticias.show', $noticia->slug))->assertOk()->assertSee('Nota publica');
    }

    public function test_el_menu_solo_muestra_whatsapp_al_administrador(): void
    {
        $this->actingAs($this->usuario('Editor'))->get(route('noticias.index'))
            ->assertDontSee(route('whatsapp.masivovista'));
        $this->actingAs($this->usuario('Administrator'))->get(route('noticias.index'))
            ->assertSee(route('whatsapp.masivovista'));
    }
}
