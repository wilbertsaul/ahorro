<?php

namespace App\Ahorro;

use App\Models\Entidad;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/** Visita páginas oficiales. No evade bloqueos: si un sitio no permite el acceso, lo informa. */
class Descargador
{
    public function __construct(private Robots $robots) {}

    /** @return array{ok:bool, codigo:?int, motivo:?string, texto:string, pdf:bool, fuera:bool} */
    public function leer(string $url, Entidad $entidad): array
    {
        $r = ['ok' => false, 'codigo' => null, 'motivo' => null, 'texto' => '', 'pdf' => false, 'fuera' => false];
        if (! $entidad->esOficial($url)) {
            return ['motivo' => 'El enlace no pertenece a un dominio oficial de la entidad', 'fuera' => true] + $r;
        }
        $url = strtok($url, '#');
        if (! $this->robots->permite($url)) {
            return ['motivo' => 'El robots.txt del sitio no permite la visita, o no respondió'] + $r;
        }
        $fuera = false;
        try {
            $resp = Http::withUserAgent(config('ahorro.robot.agente'))
                ->timeout(config('ahorro.robot.espera'))
                ->withOptions(['allow_redirects' => [
                    'max' => 5, 'protocols' => ['https'],
                    'on_redirect' => function (RequestInterface $q, ResponseInterface $s, UriInterface $a) use ($entidad, &$fuera) {
                        if (! $entidad->esOficial((string) $a)) {
                            $fuera = true;
                            throw new \RuntimeException('Redirige a otro dominio: '.$a->getHost());
                        }
                    },
                ]])
                ->get($url);
        } catch (\Throwable $e) {
            return ['motivo' => $fuera ? $e->getMessage() : 'No respondió', 'fuera' => $fuera] + $r;
        } finally {
            usleep(config('ahorro.robot.pausa_ms') * 1000);
        }
        $r['codigo'] = $resp->status();
        if (! $resp->successful()) {
            return ['motivo' => 'Respondió con el código '.$resp->status()] + $r;
        }
        if (strlen($resp->body()) > config('ahorro.robot.maximo_bytes')) {
            return ['motivo' => 'El documento es demasiado grande'] + $r;
        }
        $r['pdf'] = str_starts_with($resp->body(), '%PDF');
        $r['texto'] = $r['pdf'] ? $this->textoPdf($resp) : self::textoHtml($resp->body());
        if ($r['texto'] === '') {
            return ['motivo' => $r['pdf'] ? 'No se pudo extraer el texto del PDF' : 'La página no tiene texto que se pueda leer'] + $r;
        }
        $r['ok'] = true;

        return $r;
    }

    private function textoPdf(Response $resp): string
    {
        $p = Process::timeout(60)->input($resp->body())->run(['pdftotext', '-layout', '-enc', 'UTF-8', '-', '-']);

        return $p->successful() ? self::limpiar($p->output()) : '';
    }

    public static function textoHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#is', ' ', $html) ?? '';

        return self::limpiar(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function limpiar(string $t): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', mb_scrub($t)) ?? '');
    }
}
