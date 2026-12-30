<?php

namespace App\Ahorro;

use Illuminate\Support\Facades\Http;

/** Lee robots.txt y dice si nuestro robot puede visitar una ruta. */
class Robots
{
    private array $reglas = [];

    public function permite(string $url): bool
    {
        $p = parse_url($url);
        $base = $p['scheme'].'://'.$p['host'];
        $this->reglas[$base] ??= $this->leer($base);
        if ($this->reglas[$base] === false) {
            return false;
        }

        return self::evaluar($this->reglas[$base], ($p['path'] ?? '/').(isset($p['query']) ? '?'.$p['query'] : ''));
    }

    private function leer(string $base): array|false
    {
        try {
            $r = Http::withUserAgent(config('ahorro.robot.agente'))->timeout(config('ahorro.robot.espera'))->get($base.'/robots.txt');
        } catch (\Throwable) {
            return false;
        }
        if ($r->serverError()) {
            return false;
        }

        // Algunos sitios devuelven su portada en lugar de un robots.txt: eso no contiene reglas.
        return $r->successful() ? self::interpretar($r->body()) : [];
    }

    /** @return array<array{0:string,1:string}> Reglas del grupo "*". */
    public static function interpretar(string $texto): array
    {
        $reglas = [];
        $aplica = false;
        $enAgentes = false;
        foreach (preg_split('/\R/', $texto) as $linea) {
            $linea = trim(preg_replace('/#.*/', '', $linea));
            if (! preg_match('/^(user-agent|allow|disallow)\s*:\s*(.*)$/i', $linea, $m)) {
                continue;
            }
            $campo = strtolower($m[1]);
            if ($campo === 'user-agent') {
                $propio = $m[2] === '*' || stripos($m[2], 'AhorroPeruBot') === 0;
                $aplica = $enAgentes ? ($aplica || $propio) : $propio;
                $enAgentes = true;

                continue;
            }
            $enAgentes = false;
            if ($aplica && $m[2] !== '') {
                $reglas[] = [$campo, $m[2]];
            }
        }

        return $reglas;
    }

    public static function evaluar(array $reglas, string $ruta): bool
    {
        $mejor = -1;
        $permite = true;
        foreach ($reglas as [$campo, $patron]) {
            $regex = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($patron, '#')).'#';
            $largo = strlen($patron);
            if (preg_match($regex, $ruta) && ($largo > $mejor || ($largo === $mejor && $campo === 'allow'))) {
                $mejor = $largo;
                $permite = $campo === 'allow';
            }
        }

        return $permite;
    }
}
