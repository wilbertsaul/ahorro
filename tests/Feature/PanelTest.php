<?php

namespace Tests\Feature;

use App\Http\Middleware\SoloPanel;
use App\Models\Entidad;
use App\Models\Oferta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 15:00', 'America/Lima'));
        $this->artisan('ahorro:cargar');
        config(['ahorro.panel' => base64_encode(bcrypt('una-clave-de-prueba'))]);
    }

    public function test_todo_exige_clave(): void
    {
        $id = Oferta::value('id');
        foreach (['/panel', '/panel/oferta', "/panel/oferta/$id", '/panel/sbs'] as $u) {
            $this->get($u)->assertRedirect('/panel/entrar');
        }
        foreach (["/panel/oferta/$id/verificar", "/panel/oferta/$id/estado", '/panel/oferta', '/panel/revision/1/atender'] as $u) {
            $this->post($u, ['estado' => 'descartada'])->assertRedirect('/panel/entrar');
        }
        $this->assertSame(0, Oferta::where('estado', 'descartada')->count());
    }

    public function test_entrar(): void
    {
        $this->post('/panel/entrar', ['clave' => 'mala'])->assertSessionHasErrors('clave');
        $this->post('/panel/entrar', ['clave' => 'una-clave-de-prueba'])->assertRedirect('/panel');
        $this->get('/panel')->assertOk()->assertSee('Cuenta Imparable')->assertHeader('X-Robots-Tag');
        // Cambiar la clave cierra las sesiones abiertas.
        config(['ahorro.panel' => base64_encode(bcrypt('otra-clave-distinta'))]);
        $this->get('/panel')->assertRedirect('/panel/entrar');
    }

    public function test_sin_clave_configurada_nadie_entra(): void
    {
        config(['ahorro.panel' => null]);
        $this->post('/panel/entrar', ['clave' => ''])->assertSessionHasErrors();
        $this->post('/panel/entrar', ['clave' => 'x'])->assertSessionHasErrors();
        $this->withSession(['panel' => SoloPanel::marca()])->get('/panel')->assertRedirect('/panel/entrar');
    }

    public function test_limita_los_intentos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/panel/entrar', ['clave' => 'mala']);
        }
        $this->post('/panel/entrar', ['clave' => 'mala'])->assertStatus(429);
    }

    public function test_aprobar_exige_datos_completos(): void
    {
        $this->withSession(['panel' => SoloPanel::marca()]);
        $o = Oferta::where('clave', 'pibank')->first();
        $this->post("/panel/oferta/{$o->id}/estado", ['estado' => 'aprobada'])->assertSessionHasErrors('accion');
        $this->assertSame('pendiente', $o->fresh()->estado);

        $datos = [
            'entidad_id' => $o->entidad_id, 'nombre' => 'Pibank', 'producto' => 'libre', 'tramos' => '0; ; 5.00', 'apertura_desde' => '2026-12-01',
            'duracion_tipo' => 'dias', 'duracion_dias' => 90, 'pasos' => "Uno\nDos", 'enlace_apertura' => 'https://pibank.pe/', 'fuente_url' => 'https://pibank.pe/', 'accion' => 'aprobar',
        ];
        $this->post("/panel/oferta/{$o->id}", ['enlace_apertura' => 'https://malo.com'] + $datos)->assertSessionHasErrors('enlace_apertura');
        $this->post("/panel/oferta/{$o->id}", ['tramos' => '0; ; 45.2'] + $datos)->assertSessionHasErrors('tramos');
        $this->post("/panel/oferta/{$o->id}", ['tramos' => 'hola'] + $datos)->assertSessionHasErrors('tramos');
        $this->post("/panel/oferta/{$o->id}", $datos)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Pibank')->assertSee('sin fecha de fin publicada');
        $this->post("/panel/oferta/{$o->id}/estado", ['estado' => 'pendiente']);
        $this->get('/')->assertDontSee('Pibank');
    }

    public function test_registrar_una_campana_futura(): void
    {
        $this->withSession(['panel' => SoloPanel::marca()]);
        $this->get('/panel/oferta')->assertOk();
        $this->post('/panel/oferta', [
            'entidad_id' => Entidad::where('slug', 'alfin')->value('id'), 'nombre' => 'Enero', 'producto' => 'plazo', 'tramos' => "500; ; 5.50; 360\n500; 1000; 4; 180",
            'apertura_desde' => '2027-01-01', 'apertura_hasta' => '2027-01-31', 'duracion_tipo' => 'plazo', 'pasos' => 'Uno',
            'enlace_apertura' => 'https://alfinbanco.pe/x', 'fuente_url' => 'https://alfinbanco.pe/x', 'accion' => 'aprobar',
        ])->assertSessionHasNoErrors();
        $o = Oferta::where('nombre', 'Enero')->first();
        $this->assertSame('programada', $o->situacion()[0]);
        $this->get("/panel/oferta/{$o->id}")->assertOk()->assertSee('500; ; 5.5; 360');
        // La revisión diaria la mantiene verificada hasta que empieza.
        $o->update(['verificacion_vence' => '2027-01-02 05:00:00']);
        $this->get('/plazo-fijo?monto=500')->assertDontSee('5.50');
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00', 'America/Lima'));
        $this->get('/plazo-fijo')->assertSee('Alfin Banco');
    }
}
