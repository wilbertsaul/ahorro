<?php

namespace Tests\Feature;

use App\Ahorro\Calculadora;
use App\Http\Controllers\OfertasController;
use App\Models\Entidad;
use App\Models\Oferta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VigenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 15:00', 'America/Lima'));
        $this->artisan('ahorro:cargar')->assertSuccessful();
    }

    private function de(string $clave): Oferta
    {
        return Oferta::where('clave', $clave)->firstOrFail();
    }

    private function gana(string $clave, float $monto, int $dias): ?float
    {
        return Calculadora::calcular($this->de($clave), $monto, $dias)['gana'] ?? null;
    }

    public function test_ganancias_verificadas(): void
    {
        $this->assertSame(222.52, $this->gana('confianza-app', 10000, 180));
        $this->assertSame(168.1, $this->gana('bancom-preferencial', 10000, 180));
        $this->assertSame(76.09, $this->gana('mibanco-full-ahorro', 10000, 180));
        $this->assertSame(61.92, $this->gana('huancayo-escala-digital', 10000, 180));
        $this->assertSame(72.34, $this->gana('scotiabank-cuenta-digital', 10000, 180));
        $this->assertSame(198.04, $this->gana('caja-ica-flexitotal', 10000, 180));
        $this->assertSame(29.78, $this->gana('caja-ica-flexitotal', 2000, 180));
        $this->assertSame(1170.0, $this->gana('alfin-plazo', 20000, 360));
    }

    public function test_tasa_posterior_se_suma_solo_si_se_informa(): void
    {
        $c = Calculadora::calcular($this->de('confianza-app'), 10000, 360);
        $this->assertSame(180, $c['dias_resto']);
        $this->assertEqualsWithDelta(10222.52 * (1.0075 ** 0.5 - 1), $c['gana_resto'], 0.01);
        $b = Calculadora::calcular($this->de('bancom-preferencial'), 10000, 360);
        $this->assertSame(0.0, $b['gana_resto']);
        $this->assertTrue($b['resto_desconocido']);
    }

    public function test_tramos_en_sus_limites_y_mantenimiento(): void
    {
        $o = $this->de('confianza-app');
        $this->assertSame([0.75, 2.5, 4.5, 4.8], [$o->tasaPara(2000), $o->tasaPara(2000.01), $o->tasaPara(10000), $o->tasaPara(10000.01)]);
        $this->assertSame(0.0, (float) Calculadora::calcular($this->de('mibanco-full-ahorro'), 1000, 90)['costo']);
        $this->assertSame(24.0, Calculadora::calcular($this->de('mibanco-full-ahorro'), 999, 90)['costo']);
        $this->assertNull($this->gana('alfin-plazo', 499, 360));
        $this->assertNull($this->gana('bbva-plazo-internet', 30000, 360));
        $this->assertNull($this->gana('alfin-plazo', 1000, 365));
    }

    public function test_una_tasa_alta_con_tope_no_sale_primera(): void
    {
        $filas = OfertasController::ordenar(Oferta::publicables()->with('entidad')->where('producto', 'libre')->get(), 20000, 360);
        $this->assertSame('financiera-confianza', $filas[0]['oferta']->entidad->slug);
        $this->assertSame('scotiabank', $filas->last()['oferta']->entidad->slug);
    }

    public function test_desaparecen_a_medianoche_de_lima(): void
    {
        Oferta::query()->update(['verificacion_vence' => '2027-01-20']);
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:59:59', 'America/Lima'));
        $this->assertSame(14, Oferta::publicables()->count());
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:00', 'America/Lima'));
        $this->assertSame(['mibanco-full-ahorro'], Oferta::publicables()->pluck('clave')->all());
        Carbon::setTestNow(Carbon::parse('2027-01-02 19:00:00', 'America/Lima'));
        $this->get('/')->assertOk()->assertSee('último día');
        Carbon::setTestNow(Carbon::parse('2027-01-03 00:00:00', 'America/Lima'));
        $this->get('/')->assertOk()->assertSee('Estamos verificando las tasas de este mes')->assertDontSee('Mibanco');
    }

    public function test_no_se_publica_sin_verificar_sin_inicio_programada_o_pendiente(): void
    {
        $o = $this->de('bancom-preferencial');
        $visible = fn () => Oferta::publicables()->where('id', $o->id)->exists();
        $this->assertTrue($visible());
        foreach ([
            ['verificacion_vence' => now()], ['apertura_desde' => null], ['apertura_desde' => '2026-12-29'],
            ['estado' => 'pendiente'], ['duracion_hasta' => '2026-12-28'],
        ] as $cambio) {
            $original = $o->fresh()->getRawOriginal();
            $o->update($cambio);
            $this->assertFalse($visible(), json_encode($cambio));
            $this->assertNotSame('vigente', $o->fresh()->situacion()[0]);
            Oferta::where('id', $o->id)->update(array_intersect_key($original, $cambio));
            $o->refresh();
        }
        $o->entidad->update(['autorizacion_verificada_en' => null]);
        $this->assertFalse($visible());
    }

    public function test_la_situacion_del_panel_coincide_con_lo_publicado(): void
    {
        foreach (['2026-12-28 15:00', '2026-12-31 23:59', '2027-01-01 00:00', '2027-03-01 00:00'] as $t) {
            Carbon::setTestNow(Carbon::parse($t, 'America/Lima'));
            Oferta::query()->update(['verificacion_vence' => now()->addDay()]);
            $panel = Oferta::with('entidad')->get()->filter(fn ($o) => $o->situacion()[0] === 'vigente')->pluck('id')->sort()->values()->all();
            $this->assertSame(Oferta::publicables()->orderBy('id')->pluck('id')->all(), $panel);
        }
    }

    public function test_paginas_publicas_sin_cookies_ni_datos_pendientes(): void
    {
        foreach (['/', '/?monto=abc&meses=99', '/?monto[]=1', '/plazo-fijo', '/plazo-fijo?monto=20000&plazo=180', '/metodologia', '/terminos', '/privacidad', '/contacto', '/robots.txt', '/sitemap.xml', '/guias/que-es-la-trea', '/guias/ahorro-o-plazo-fijo', '/guias/seguro-de-depositos'] as $u) {
            $r = $this->get($u)->assertOk();
            $this->assertEmpty($r->headers->getCookies(), $u);
        }
        $this->get('/')->assertSee('30 abr. 2027')->assertSee('123 días')->assertSee('cuentadigital.bancom.pe')->assertDontSee('Santander')->assertDontSee('Pibank');
        $this->get('/?monto=%3Cscript%3E')->assertDontSee('<script>', false);
        $this->get('/entidad/no-existe')->assertNotFound();
        $this->get('/entidad/banbif')->assertOk()->assertSee('no hay ofertas confirmadas')->assertSee('noindex', false);
    }

    public function test_enlaces_solo_a_dominios_oficiales(): void
    {
        $e = Entidad::where('slug', 'bancom')->first();
        $this->assertTrue($e->esOficial('https://cuentadigital.bancom.pe/x'));
        foreach (['http://bancom.pe', 'https://bancom.pe.malo.com', 'https://otrobancom.pe', 'https://bancom.pe@malo.com', 'javascript:alert(1)', '', null] as $u) {
            $this->assertFalse($e->esOficial($u), (string) $u);
        }
        foreach (Oferta::with('entidad')->get() as $o) {
            $this->assertTrue($o->entidad->esOficial($o->fuente_url), $o->clave);
            $this->assertTrue($o->enlace_apertura === null || $o->entidad->esOficial($o->enlace_apertura), $o->clave);
        }
        $this->de('bancom-preferencial')->update(['enlace_ok' => false]);
        $this->get('/')->assertDontSee('href="https://cuentadigital.bancom.pe', false);
    }

    public function test_la_persona_confirma_por_mas_tiempo_que_el_robot(): void
    {
        $o = $this->de('bancom-preferencial');
        $o->verificar()->save();
        $this->assertSame('2026-12-30 15:00', $o->fresh()->verificacion_vence->format('Y-m-d H:i'));
        $o->verificar(persona: true)->save();
        $this->assertSame('2027-01-04 15:00', $o->fresh()->verificacion_vence->format('Y-m-d H:i'));
        $o->verificar()->save();
        $this->assertSame('2027-01-04 15:00', $o->fresh()->verificacion_vence->format('Y-m-d H:i'));
        // Aunque la confirmación siga valiendo, la campaña cerrada no se muestra.
        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00', 'America/Lima'));
        $this->assertFalse(Oferta::publicables()->where('id', $o->id)->exists());
    }

    public function test_cargar_completa_solo_las_que_esperaban_datos(): void
    {
        $this->de('santander-imparable')->update(['duracion_tipo' => 'no_informada', 'duracion_hasta' => null]);
        $retirada = $this->de('bancom-preferencial');
        $retirada->update(['estado' => 'pendiente', 'nombre' => 'Retirada por mí']);
        $this->artisan('ahorro:cargar')->assertSuccessful();
        $this->assertSame('2027-04-30', $this->de('santander-imparable')->duracion_hasta->toDateString());
        $this->assertSame('pendiente', $this->de('santander-imparable')->estado);
        $this->assertSame('Retirada por mí', $retirada->fresh()->nombre);
    }

    public function test_las_nuevas_se_pueden_aprobar_y_siguen_en_enero(): void
    {
        config(['ahorro.panel' => base64_encode(bcrypt('x'))]);
        $this->withSession(['panel' => \App\Http\Middleware\SoloPanel::marca()]);
        foreach (['santander-imparable', 'arequipa-caja-digital', 'arequipa-plazo-digital'] as $c) {
            $this->post('/panel/oferta/'.$this->de($c)->id.'/estado', ['estado' => 'aprobada'])->assertSessionHasNoErrors();
        }
        $this->assertSame(1000.0, $this->gana('arequipa-plazo-digital', 20000, 360));
        Carbon::setTestNow(Carbon::parse('2027-01-03 10:00', 'America/Lima'));
        $this->assertEqualsCanonicalizing(['santander-imparable', 'arequipa-caja-digital', 'arequipa-plazo-digital'], Oferta::publicables()->pluck('clave')->all());
        $this->get('/')->assertOk()->assertSee('Santander Consumer');
    }

    public function test_tarifa_regular_y_banbif_a_un_anio(): void
    {
        config(['ahorro.panel' => base64_encode(bcrypt('x'))]);
        $this->withSession(['panel' => \App\Http\Middleware\SoloPanel::marca()]);
        foreach (['banbif-digital', 'efectiva-ahorro'] as $c) {
            $this->post('/panel/oferta/'.$this->de($c)->id.'/estado', ['estado' => 'aprobada'])->assertSessionHasNoErrors();
        }
        $this->assertSame(400.0, $this->gana('banbif-digital', 10000, 360));
        $this->assertSame(450.0, $this->gana('efectiva-ahorro', 10000, 360));
        $this->assertSame(222.52, $this->gana('efectiva-ahorro', 10000, 180));
        $this->get('/?meses=12')->assertOk()->assertSee('Tarifa regular')->assertSee('28 dic. 2027');
        $this->get('/entidad/efectiva')->assertOk()->assertDontSee('Si abres hoy, la tasa');
        $this->get('/panel/oferta/'.$this->de('efectiva-ahorro')->id)->assertOk();
    }

    public function test_google_solo_si_esta_configurado(): void
    {
        $r = $this->get('/')->assertDontSee('data-ga', false)->assertDontSee('id="cookies"', false);
        $this->assertStringNotContainsString('google', $r->headers->get('Content-Security-Policy'));
        $this->get('/privacidad')->assertSee('no usan cookies');
        config(['ahorro.google.analytics' => 'G-ABC1234567', 'ahorro.google.verificacion' => 'abc']);
        $r = $this->get('/')->assertSee('data-ga="G-ABC1234567"', false)->assertSee('No, gracias')->assertSee('google-site-verification', false)->assertDontSee('googletagmanager.com', false);
        $this->assertStringContainsString('googletagmanager', $r->headers->get('Content-Security-Policy'));
        $this->assertEmpty($r->headers->getCookies());
        $this->get('/privacidad')->assertSee('_ga')->assertDontSee('no usan cookies');
        $this->assertStringNotContainsString('google', $this->get('/panel/entrar')->headers->get('Content-Security-Policy'));
    }

    public function test_buscadores(): void
    {
        preg_match('#ld\+json">(.*?)</script>#s', $this->get('/')->getContent(), $m);
        $this->assertSame('ItemList', json_decode($m[1], true)['@graph'][1]['@type']);
        $this->get('/sitemap.xml')->assertSee('/guias/que-es-la-trea')->assertSee('/entidad/bancom')->assertSee('lastmod')->assertDontSee('/entidad/prymera');
        // La ficha sigue en el buscador cuando su campaña termina, para no perder lo ganado cada mes.
        Carbon::setTestNow(Carbon::parse('2027-02-01', 'America/Lima'));
        $this->get('/entidad/bancom')->assertSee('index,follow', false)->assertSee('31 de diciembre de 2026');
        $this->get('/entidad/prymera')->assertSee('noindex', false);
    }

    public function test_cargar_no_pisa_lo_editado(): void
    {
        $this->de('alfin-plazo')->update(['nombre' => 'Editado']);
        $this->artisan('ahorro:cargar')->assertSuccessful();
        $this->assertSame('Editado', $this->de('alfin-plazo')->nombre);
        $this->assertSame(28, Oferta::count());
    }
}
