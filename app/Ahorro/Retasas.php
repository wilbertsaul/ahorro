<?php

namespace App\Ahorro;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Http;

/** Consulta las tasas que las entidades declaran a la SBS. Sirven de contraste, no se publican. */
class Retasas
{
    private CookieJar $galletas;

    /** @return array{fecha:string, filas:array, errores:string[]} */
    public function capturar(): array
    {
        $this->galletas = new CookieJar;
        $d = config('ahorro.sbs.departamento');
        $inicio = $this->pedir();
        if (! $this->opciones($inicio, 'ddlDepartamento')) {
            throw new Bloqueo(stripos($inicio, 'incapsula') !== false
                ? 'La SBS bloquea las consultas automáticas (Incapsula).'
                : 'La página de la SBS no mostró su formulario.');
        }
        $ubicado = $this->pedir($inicio, 'ddlDepartamento', ['ddlDepartamento' => $d['codigo']]);
        $fecha = null;
        $filas = $errores = [];
        foreach ($this->opciones($ubicado, 'ddlProducto') as $producto => $nombre) {
            $conProducto = $this->pedir($ubicado, 'ddlProducto', ['ddlDepartamento' => $d['codigo'], 'ddlProducto' => $producto]);
            foreach ($this->opciones($conProducto, 'ddlCondicion') as $valor => $condicion) {
                $this->pedir($conProducto, 'btnConsultar', ['ddlDepartamento' => $d['codigo'], 'ddlProducto' => $producto, 'ddlCondicion' => $valor]);
                try {
                    $html = $this->http()->get(config('ahorro.sbs.resultados'))->throw()->body();
                    $r = self::interpretar($html, $d['nombre'], $nombre, $condicion);
                    $fecha ??= $r['fecha'];
                    $filas = array_merge($filas, $r['filas']);
                } catch (\UnexpectedValueException $e) {
                    $errores[] = $condicion.': '.$e->getMessage();
                }
            }
        }
        if (! $filas) {
            throw new \RuntimeException('La SBS no devolvió datos. '.implode(' ', array_slice($errores, 0, 3)));
        }

        return compact('fecha', 'filas', 'errores');
    }

    /**
     * El servidor recuerda la consulta anterior y a veces la devuelve en lugar de la pedida.
     * Por eso se comprueban el departamento, el producto y la condición de la respuesta.
     */
    public static function interpretar(string $html, string $departamento, string $producto, string $condicion): array
    {
        $x = self::xpath($html);
        $dato = fn (string $id) => self::texto($x->evaluate("string(//*[@id='$id'])"));
        foreach (['Lbl_dpto' => $departamento, 'Lbl_prod' => $producto, 'Lbl_condicion' => $condicion] as $id => $esperado) {
            if ($dato($id) !== self::texto($esperado)) {
                throw new \UnexpectedValueException("se pidió \"$esperado\" y la respuesta dice \"{$dato($id)}\"");
            }
        }
        if (! preg_match('#(\d{2})/(\d{2})/(\d{4})#', $dato('LblFecha'), $f)) {
            throw new \UnexpectedValueException('la respuesta no indica la fecha');
        }
        [$monto, $plazo] = self::montoYPlazo($condicion);
        $columna = [];
        foreach ($x->query("//*[@id='myTable']//th") as $i => $th) {
            $t = mb_strtoupper(self::texto($th->textContent));
            $clave = match (true) {
                str_contains($t, 'ENTIDAD') => 'entidad',
                str_contains($t, 'MONTO FINAL') => 'monto_final',
                str_contains($t, 'MÁXIMA S/') => 'trea_maxima',
                str_contains($t, 'US$') => null,
                str_contains($t, 'TREA') => 'trea',
                default => null,
            };
            if ($clave) {
                $columna[$clave] = $i;
            }
        }
        if (! isset($columna['entidad'], $columna['trea'])) {
            throw new \UnexpectedValueException('cambió el formato de la tabla');
        }
        $filas = [];
        foreach ($x->query("//*[@id='myTable']//tbody/tr") as $tr) {
            $c = [];
            foreach ($x->query('./td', $tr) as $td) {
                $c[] = self::texto($td->textContent);
            }
            $n = fn (string $k) => isset($columna[$k], $c[$columna[$k]]) ? self::numero($c[$columna[$k]]) : null;
            $fila = [
                'entidad' => $c[$columna['entidad']] ?? '', 'producto' => $producto, 'condicion' => $condicion,
                'monto' => $monto, 'plazo' => $plazo, 'trea' => $n('trea'), 'trea_maxima' => $n('trea_maxima'), 'monto_final' => $n('monto_final'),
            ];
            if ($fila['entidad'] === '' || $fila['trea'] === null) {
                throw new \UnexpectedValueException('hay una fila que no se pudo leer');
            }
            $filas[] = $fila + self::validar($fila);
        }
        if (! $filas) {
            throw new \UnexpectedValueException('la tabla está vacía');
        }

        return ['fecha' => "$f[3]-$f[2]-$f[1]", 'filas' => $filas];
    }

    /** Descarta errores de la propia fuente, como una tasa de 45.2 % cuyo monto final equivale a 5.2 %. */
    public static function validar(array $f): array
    {
        $motivo = null;
        if ($f['trea'] < 0 || $f['trea'] > config('ahorro.sbs.tasa_maxima')) {
            $motivo = 'Tasa fuera de rango';
        }
        if ($f['monto'] && $f['plazo'] && $f['monto_final'] !== null) {
            if ($f['monto_final'] <= 0) {
                return ['valida' => false, 'motivo' => 'No ofrece este depósito'];
            }
            $real = (($f['monto_final'] / $f['monto']) ** (360 / $f['plazo']) - 1) * 100;
            if (abs($real - $f['trea']) > config('ahorro.sbs.tolerancia')) {
                $motivo = 'El monto final equivale a '.number_format($real, 2).' %, no a '.number_format($f['trea'], 2).' %';
            }
        }

        return ['valida' => $motivo === null, 'motivo' => $motivo];
    }

    /** "DEPOSITOS A PLAZO POR S/ 10 000 A 180 DIAS" → [10000, 180] */
    public static function montoYPlazo(string $condicion): array
    {
        return preg_match('/POR (?:S\/|US\$)\s*([\d ]+?) A (\d+) DIAS/u', $condicion, $m)
            ? [(float) str_replace(' ', '', $m[1]), (int) $m[2]] : [null, null];
    }

    private function http()
    {
        return Http::withUserAgent(config('ahorro.robot.agente'))->timeout(45)->retry(2, 2000)->withOptions(['cookies' => $this->galletas]);
    }

    private function pedir(?string $html = null, string $evento = '', array $valores = []): string
    {
        if ($html === null) {
            return $this->http()->get(config('ahorro.sbs.inicio'))->throw()->body();
        }
        usleep(config('ahorro.robot.pausa_ms') * 1000);
        $x = self::xpath($html);
        $campos = [];
        foreach ($x->query('//form//input[@name]') as $i) {
            if (! in_array(strtolower($i->getAttribute('type')), ['submit', 'image', 'button'], true)) {
                $campos[$i->getAttribute('name')] = $i->getAttribute('value');
            }
        }
        foreach ($x->query('//form//select[@name]') as $s) {
            $campos[$s->getAttribute('name')] = $x->evaluate('string(.//option[@selected]/@value)', $s);
        }

        return $this->http()->asForm()->post(config('ahorro.sbs.inicio'), array_merge($campos, $valores, ['__EVENTTARGET' => $evento]))->throw()->body();
    }

    private function opciones(string $html, string $nombre): array
    {
        $x = self::xpath($html);
        $r = [];
        foreach ($x->query("//select[@name='$nombre']/option") as $o) {
            if ($o->getAttribute('value') !== '') {
                $r[$o->getAttribute('value')] = self::texto($o->textContent);
            }
        }

        return $r;
    }

    private static function xpath(string $html): \DOMXPath
    {
        $d = new \DOMDocument;
        @$d->loadHTML('<?xml encoding="UTF-8">'.mb_scrub($html), LIBXML_NONET);

        return new \DOMXPath($d);
    }

    private static function texto(string $t): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $t));
    }

    private static function numero(string $t): ?float
    {
        $t = str_replace([',', '%', ' '], '', $t);

        return is_numeric($t) ? (float) $t : null;
    }
}
