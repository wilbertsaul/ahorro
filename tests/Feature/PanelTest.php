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
        foreach (["/panel/oferta/$id/verificar", "/panel/oferta/$id/estado", '/panel/oferta', '/panel/avisos/atender'] as $u) {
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
            'entidad_id' => $o->entidad_id, 'nombre' => 'Pibank', 'producto' => 'libre', 'tramos' => [['desde' => '0', 'hasta' => '', 'tasa' => '5.00', 'plazo' => ''], ['desde' => null]], 'apertura_desde' => '2026-12-01',
            'duracion_tipo' => 'dias', 'duracion_dias' => 90, 'pasos' => "Uno\nDos", 'enlace_apertura' => 'https://pibank.pe/', 'fuente_url' => 'https://pibank.pe/', 'accion' => 'aprobar',
        ];
        $this->post("/panel/oferta/{$o->id}", ['enlace_apertura' => 'https://malo.com'] + $datos)->assertSessionHasErrors('enlace_apertura');
        $this->post("/panel/oferta/{$o->id}", ['tramos' => [['desde' => '0', 'tasa' => '45.2']]] + $datos)->assertSessionHasErrors('tramos');
        $this->post("/panel/oferta/{$o->id}", ['tramos' => [['desde' => 'hola', 'tasa' => '5']]] + $datos)->assertSessionHasErrors('tramos');
        $this->post("/panel/oferta/{$o->id}", $datos)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Pibank')->assertSee('sin fecha de fin publicada');
        $this->post("/panel/oferta/{$o->id}/estado", ['estado' => 'pendiente']);
        $this->get('/')->assertDontSee('Pibank');
    }

    public function test_solo_ofrece_aprobar_las_completas(): void
    {
        $r = $this->withSession(['panel' => SoloPanel::marca()])->get('/panel')->assertOk()->assertSee('Lista para aprobar')->assertSee('Revisar');
        $listas = Oferta::with('entidad')->get()->filter(fn ($o) => $o->situacion()[0] === 'lista');
        $this->assertGreaterThanOrEqual(5, $listas->count());
        $this->assertSame($listas->count(), substr_count($r->getContent(), 'value="aprobada"'));
        foreach ($listas as $o) {
            $this->post("/panel/oferta/{$o->id}/estado", ['estado' => 'aprobada'])->assertSessionHasNoErrors();
        }
    }

    public function test_revisar_una_publicada(): void
    {
        $this->withSession(['panel' => SoloPanel::marca()]);
        $o = Oferta::where('clave', 'bbva-plazo-internet')->first();
        $datos = [
            'entidad_id' => $o->entidad_id, 'nombre' => $o->nombre, 'producto' => 'plazo', 'duracion_tipo' => 'plazo', 'fuente_url' => $o->fuente_url, 'enlace_apertura' => $o->enlace_apertura,
            'apertura_desde' => '2026-12-01', 'apertura_hasta' => '2026-12-31', 'pasos' => 'Uno', 'nota' => 'Confirmado por teléfono',
            'tramos' => [['desde' => '10000', 'hasta' => '', 'tasa' => '3.95', 'plazo' => '360']],
        ];
        $this->post("/panel/oferta/{$o->id}", $datos + ['accion' => 'aprobar'])->assertSessionHasNoErrors();
        $this->get('/plazo-fijo')->assertSee('395.00')->assertDontSee('Confirmado por teléfono');
        $this->get('/panel')->assertSee('Confirmado por teléfono');
        $this->post("/panel/oferta/{$o->id}", $datos + ['accion' => 'guardar']);
        $this->get('/plazo-fijo')->assertDontSee('395.00');
        $this->from("/panel/oferta/{$o->id}")->followingRedirects()->post("/panel/oferta/{$o->id}", ['tramos' => [['desde' => '1', 'tasa' => '99', 'plazo' => '360']]] + $datos)->assertOk()->assertSee('fila 1')->assertSee('value="99"', false);
    }

    public function test_atender_avisos_en_grupo(): void
    {
        $this->withSession(['panel' => SoloPanel::marca()]);
        $r = array_map(fn ($i) => \App\Models\Revision::anotar('sin_acceso', "h$i", "Aviso $i"), range(1, 5));
        $this->get('/panel')->assertSee('Hay 5 avisos')->assertSeeInOrder(['Plazo fijo', 'Avisos por atender (5)', 'Aviso 5']);
        $pendientes = fn () => \App\Models\Revision::whereNull('atendida_en')->count();
        $this->post('/panel/avisos/atender', ['accion' => 'seleccionados', 'hasta' => $r[4]->id])->assertSessionHasErrors('ids');
        $this->assertSame(5, $pendientes());
        $this->post('/panel/avisos/atender', ['accion' => 'seleccionados', 'hasta' => $r[4]->id, 'ids' => [$r[0]->id, $r[2]->id]])->assertSessionHas('aviso', '2 avisos atendidos.');
        $this->assertSame(3, $pendientes());
        // Un aviso que llegó después de abrir la página no se atiende sin haberlo visto.
        $this->post('/panel/avisos/atender', ['accion' => 'todos', 'hasta' => $r[3]->id]);
        $this->assertSame(['Aviso 5'], \App\Models\Revision::whereNull('atendida_en')->pluck('mensaje')->all());
    }

    public function test_registrar_una_campana_futura(): void
    {
        $this->withSession(['panel' => SoloPanel::marca()]);
        $this->get('/panel/oferta')->assertOk();
        $this->post('/panel/oferta', [
            'entidad_id' => Entidad::where('slug', 'alfin')->value('id'), 'nombre' => 'Enero', 'producto' => 'plazo', 'tramos' => [['desde' => '500', 'hasta' => '', 'tasa' => '5.50', 'plazo' => '360'], ['desde' => '500', 'hasta' => '1,000', 'tasa' => '4', 'plazo' => '180']],
            'apertura_desde' => '2027-01-01', 'apertura_hasta' => '2027-01-31', 'duracion_tipo' => 'plazo', 'pasos' => 'Uno',
            'enlace_apertura' => 'https://alfinbanco.pe/x', 'fuente_url' => 'https://alfinbanco.pe/x', 'accion' => 'aprobar',
        ])->assertSessionHasNoErrors();
        $o = Oferta::where('nombre', 'Enero')->first();
        $this->assertSame('programada', $o->situacion()[0]);
        $this->get("/panel/oferta/{$o->id}")->assertOk()->assertSee('name="tramos[1][hasta]" value="1000"', false);
        // La revisión diaria la mantiene verificada hasta que empieza.
        $o->update(['verificacion_vence' => '2027-01-02 05:00:00']);
        $this->get('/plazo-fijo?monto=500')->assertDontSee('5.50');
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00', 'America/Lima'));
        $this->get('/plazo-fijo')->assertSee('Alfin Banco');
    }
}
