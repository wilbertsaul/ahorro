<?php

namespace Tests\Feature;

use App\Ahorro\Descargador;
use App\Ahorro\Evidencia;
use App\Ahorro\Retasas;
use App\Ahorro\Robots;
use App\Models\Oferta;
use App\Models\Revision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ActualizacionTest extends TestCase
{
    use RefreshDatabase;

    private const PLAZO = 'PLAZO FIJO EN SOLES';

    private const C180 = 'DEPOSITOS A PLAZO POR S/ 10 000 A 180 DIAS';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Carbon::setTestNow(Carbon::parse('2026-12-29 05:00', 'America/Lima'));
        $this->artisan('ahorro:cargar');
    }

    private function sbs(array $filas, string $dpto = 'LIMA', string $cond = self::C180, string $prod = self::PLAZO): string
    {
        $tr = implode('', array_map(fn ($f) => "<tr> <td>$f[0]</td> <td align=right>$f[1]</td> <td align=right>$f[2] % </td></tr>", $filas));

        return "<html><body><span id=\"LblFecha\">Al 28/12/2026</span><span id=\"Lbl_dpto\">$dpto</span><span id=\"Lbl_prod\">$prod</span><span id=\"Lbl_condicion\">$cond</span>
        <table id=\"myTable\"><thead><tr><th>Entidad</th><th>Monto Final a Retirar (S/.)</th><th>Tasa de Rendimiento<br>Efectivo Anual<br>(TREA) (%)</th></tr></thead><tbody>$tr</tbody></table></body></html>";
    }

    public function test_sbs_pone_en_cuarentena_sus_propios_errores(): void
    {
        $r = Retasas::interpretar($this->sbs([['FINANCIERA CONFIANZA', '10,257.00', '45.2'], ['COMPARTAMOS BANCO', '10,460.00', '4.6'], ['ALFIN BANCO', '10,227.41', '4.6'], ['X', '0.00', '0']]), 'LIMA', self::PLAZO, self::C180);
        $this->assertSame('2026-12-28', $r['fecha']);
        $this->assertSame([false, false, true, false], array_column($r['filas'], 'valida'));
        $this->assertSame([10000.0, 180], [$r['filas'][0]['monto'], $r['filas'][0]['plazo']]);
    }

    public function test_sbs_rechaza_otro_departamento_u_otra_condicion(): void
    {
        foreach ([['JUNIN', self::C180], ['LIMA', 'RENDIMIENTO ASOCIADO A LOS DEPOSITOS CTS']] as [$d, $c]) {
            try {
                Retasas::interpretar($this->sbs([['X', '1', '1']], $d, $c), 'LIMA', self::PLAZO, self::C180);
                $this->fail('Debió rechazarse');
            } catch (\UnexpectedValueException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function fingirSbs(string $trea, string $final): void
    {
        $form = fn ($sel) => '<form><input type="hidden" name="__VIEWSTATE" value="v"><select name="ddlDepartamento"><option value=""></option><option value="15" selected>LIMA</option></select><select name="ddlProducto"><option value=""></option><option value="07">'.self::PLAZO.'</option></select>'.$sel.'</form>';
        $cond = '<select name="ddlCondicion"><option value=""></option><option value="00156|2">DEPOSITOS A PLAZO POR S/ 20 000 A 360 DIAS</option></select>';
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            '*RetasasResultados*' => Http::response($this->sbs([['ALFIN BANCO', $final, $trea]], 'LIMA', 'DEPOSITOS A PLAZO POR S/ 20 000 A 360 DIAS')),
            '*retasasInicio*' => fn ($r) => Http::response($form(($r['ddlProducto'] ?? '') === '07' ? $cond : '<select name="ddlCondicion"></select>')),
        ]);
    }

    public function test_sbs_guarda_y_retira_la_oferta_si_registra_mas_que_la_web(): void
    {
        $this->fingirSbs('5.85', '21,170.00');
        $this->artisan('ahorro:sbs')->assertSuccessful();
        $this->assertSame(1, DB::table('tasas_sbs')->count());
        $alfin = Oferta::where('clave', 'alfin-plazo')->first();
        $this->assertSame('aprobada', $alfin->estado);

        $this->fingirSbs('6.50', '21,300.00');
        $this->artisan('ahorro:sbs')->assertSuccessful();
        $this->assertSame(1, DB::table('tasas_sbs')->count());
        $this->assertSame('pendiente', $alfin->fresh()->estado);
        $this->assertSame(1, Revision::where('tipo', 'sbs')->count());

        // Aprobada otra vez por una persona, el mismo dato no la retira de nuevo.
        $alfin->fresh()->update(['estado' => 'aprobada']);
        $this->artisan('ahorro:sbs')->assertSuccessful();
        $this->assertSame('aprobada', $alfin->fresh()->estado);
    }

    public function test_un_bloqueo_de_la_sbs_no_es_una_falla(): void
    {
        Http::fake(['*' => Http::response('<html><iframe src="/_Incapsula_Resource?x"></iframe></html>')]);
        $this->artisan('ahorro:sbs')->assertSuccessful();
        $this->artisan('ahorro:sbs')->assertSuccessful();
        $this->assertSame(1, Revision::where('tipo', 'sbs_bloqueo')->count());
        $this->assertSame(0, DB::table('tasas_sbs')->count());
        $this->assertSame(0, DB::table('ejecuciones')->where('correcta', false)->count());
    }

    public function test_explica_por_que_no_pudo_conectar(): void
    {
        $this->assertStringContainsString('certificado', Robots::causa(new \Exception('cURL error 60: SSL')));
        $this->assertStringContainsString('a tiempo', Robots::causa(new \Exception('cURL error 28: Operation')));
    }

    public function test_evidencia_reconoce_tasas_y_fechas(): void
    {
        $o = Oferta::where('clave', 'mibanco-full-ahorro')->first();
        $this->assertSame([], Evidencia::faltantes($o, 'TREA 4.50% del 01/11/2026 al 02/01/2027. Tasa hasta el 28 de febrero de 2027.'));
        $this->assertSame([], Evidencia::faltantes($o, 'Gana 4.5 % abriendo hasta el 2 de enero del 2027, pago hasta 28.02.27'));
        $this->assertCount(3, Evidencia::faltantes($o, 'TREA 14.50% hasta el 12/01/2027 o 28/02/2028'));
        $this->assertSame(0, preg_match(Evidencia::patronTasa(5.0), 'desde 5 agencias, 15%, 5.05 %'));
        $this->assertSame(1, preg_match(Evidencia::patronTasa(5.0), 'gana 5% anual'));
    }

    private function fingirMibanco(string|int $respuesta, array $extra = []): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake($extra + [
            '*/robots.txt' => Http::response("User-agent: *\nDisallow: /privado"),
            '*' => is_int($respuesta) ? Http::response('', $respuesta) : Http::response("<html><script>x</script><p>$respuesta</p></html>"),
        ]);
    }

    public function test_revision_diaria(): void
    {
        $o = Oferta::where('clave', 'mibanco-full-ahorro')->first();
        $antes = $o->verificada_en;
        $bien = 'TREA 4.50&nbsp;% hasta el 02/01/2027. La tasa rige hasta el 28/02/2027.';

        $this->fingirMibanco($bien);
        $this->artisan('ahorro:revisar --entidad=mibanco')->assertSuccessful();
        $this->assertTrue($o->fresh()->verificada_en->gt($antes));
        Http::assertSent(fn ($r) => str_contains($r->header('User-Agent')[0], 'AhorroPeruBot'));

        $marca = $o->fresh()->verificada_en;
        Carbon::setTestNow(now()->addDay());
        $this->fingirMibanco('TREA 3.00 % hasta el 31/01/2027');
        $this->artisan('ahorro:revisar --entidad=mibanco')->assertSuccessful();
        $this->assertTrue($o->fresh()->verificada_en->eq($marca));
        $this->assertSame(1, Revision::where('tipo', 'no_confirmada')->where('oferta_id', $o->id)->count());

        // Un bloqueo no oculta el botón; un enlace roto, sí.
        $this->fingirMibanco(403);
        $this->artisan('ahorro:revisar --entidad=mibanco');
        $this->assertTrue($o->fresh()->enlace_ok);
        $this->fingirMibanco(404);
        $this->artisan('ahorro:revisar --entidad=mibanco');
        $this->assertFalse($o->fresh()->enlace_ok);
        $this->assertTrue($o->fresh()->verificada_en->eq($marca));
    }

    public function test_no_sale_del_dominio_oficial(): void
    {
        $e = Oferta::where('clave', 'mibanco-full-ahorro')->first()->entidad;
        Http::fake(['*' => Http::response('')]);
        $this->assertTrue(app(Descargador::class)->leer('https://malo.com/', $e)['fuera']);
        Http::assertNothingSent();
    }

    public function test_un_pdf_distinto_no_se_confirma_solo(): void
    {
        if (! trim((string) shell_exec('which pdftotext'))) {
            $this->markTestSkipped('Falta pdftotext');
        }
        $o = Oferta::where('clave', 'mibanco-full-ahorro')->first();
        $o->update(['fuente_url' => 'https://www.mibanco.com.pe/t.pdf', 'enlace_apertura' => null]);
        Oferta::where('clave', 'mibanco-super-tasa')->delete();
        foreach (['A' => true, 'B' => false, 'C' => false] as $version => $confirma) {
            Carbon::setTestNow(now()->addHour());
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*/robots.txt' => Http::response('', 404), '*' => Http::response($this->pdf("Version $version 4.50 % 02/01/2027 28/02/2027"))]);
            $this->artisan('ahorro:revisar --entidad=mibanco')->assertSuccessful();
            $this->assertSame($confirma, $o->fresh()->verificada_en->eq(now()->startOfSecond()), $version);
        }
        $this->assertSame(2, Revision::where('tipo', 'cambio')->count());
        $this->conPanel()->post('/panel/revision/'.Revision::where('tipo', 'cambio')->latest('id')->value('id').'/atender')->assertRedirect();
        $this->artisan('ahorro:revisar --entidad=mibanco');
        $this->assertTrue($o->fresh()->verificada_en->eq(now()->startOfSecond()));
    }

    private function conPanel(): static
    {
        config(['ahorro.panel' => base64_encode(bcrypt('una-clave-de-prueba'))]);

        return $this->withSession(['panel' => \App\Http\Middleware\SoloPanel::marca()]);
    }

    private function pdf(string $t): string
    {
        $s = "BT /F1 12 Tf 50 700 Td ($t) Tj ET";
        $o = ['<</Type/Catalog/Pages 2 0 R>>', '<</Type/Pages/Kids[3 0 R]/Count 1>>', '<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>', '<</Length '.strlen($s).">>stream\n$s\nendstream", '<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>'];
        $p = "%PDF-1.4\n";
        $pos = [];
        foreach ($o as $i => $x) {
            $pos[] = strlen($p);
            $p .= ($i + 1)." 0 obj$x\nendobj\n";
        }
        $xref = strlen($p);
        $p .= "xref\n0 6\n0000000000 65535 f \n".implode('', array_map(fn ($n) => sprintf("%010d 00000 n \n", $n), $pos));

        return $p."trailer<</Size 6/Root 1 0 R>>\nstartxref\n$xref\n%%EOF";
    }

    public function test_robots(): void
    {
        $r = Robots::interpretar("User-agent: otro\nDisallow: /\n\nUser-agent: *\nDisallow: /admin/ # nota\nDisallow: /*.pdf$\nAllow: /admin/libre");
        $this->assertTrue(Robots::evaluar($r, '/app/retasas'));
        $this->assertFalse(Robots::evaluar($r, '/admin/x'));
        $this->assertTrue(Robots::evaluar($r, '/admin/libre'));
        $this->assertFalse(Robots::evaluar($r, '/a/b.pdf'));
    }

    public function test_resumen_solo_si_hay_algo(): void
    {
        $correos = fn () => count(app('mailer')->getSymfonyTransport()->messages());
        config(['ahorro.alerta' => 'aviso@ejemplo.test', 'mail.from.address' => 'sitio@ejemplo.test']);
        Oferta::query()->update(['verificacion_vence' => now()->addDays(3)]);
        $this->artisan('ahorro:resumen');
        $this->assertSame(0, $correos());
        Oferta::query()->update(['verificacion_vence' => now()->addHours(18)]);
        $this->artisan('ahorro:resumen');
        $this->assertSame(1, $correos());
    }
}
