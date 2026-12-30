<?php

namespace App\Ahorro;

use Illuminate\Support\Facades\Http;

/** Lee robots.txt y dice si nuestro robot puede visitar una ruta. */
class Robots
{
    private array $reglas = [];

    /** Por qué no se pudo leer el robots.txt, por sitio. */
    private array $fallas = [];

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

    public function motivo(string $url): string
    {
        $p = parse_url($url);
        $falla = $this->fallas[$p['scheme'].'://'.$p['host']] ?? null;

        return $falla ? 'No se pudo conectar: '.$falla : 'El robots.txt del sitio no permite la visita';
    }

    public static function causa(\Throwable $e): string
    {
        preg_match('/cURL error (\d+)/', $e->getMessage(), $m);

        return match ((int) ($m[1] ?? 0)) {
            6 => 'el nombre del sitio no existe en el DNS',
            7 => 'el sitio rechazó la conexión',
            28 => 'el sitio no respondió a tiempo',
            35, 56 => 'el sitio cortó la conexión',
            60 => 'su certificado de seguridad está incompleto o no es válido',
            default => 'error de red'.($m ? ' '.$m[1] : ''),
        };
    }

    private function leer(string $base): array|false
    {
        try {
            $r = Http::withUserAgent(config('ahorro.robot.agente'))->timeout(config('ahorro.robot.espera'))->get($base.'/robots.txt');
        } catch (\Throwable $e) {
            $this->fallas[$base] = self::causa($e);

            return false;
        }
        if ($r->serverError()) {
            $this->fallas[$base] = 'Respondió con el código '.$r->status();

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
