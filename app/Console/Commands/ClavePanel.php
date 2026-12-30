<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ClavePanel extends Command
{
    protected $signature = 'panel:clave {--guardar : Escribir el valor en .env en lugar de mostrarlo}';

    protected $description = 'Genera el valor de PANEL_CLAVE para el archivo .env';

    public function handle(): int
    {
        $clave = (string) $this->secret('Clave nueva para el panel (12 caracteres o más)');
        if (mb_strlen($clave) < 12 || $clave !== $this->secret('Repítela')) {
            $this->error('Las claves no coinciden o tienen menos de 12 caracteres.');

            return self::FAILURE;
        }
        // En base64 para que Docker Compose no interprete los signos $ del hash.
        $linea = 'PANEL_CLAVE='.base64_encode(Hash::make($clave));
        if ($this->option('guardar')) {
            $env = (string) file_get_contents(base_path('.env'));
            $nuevo = preg_replace('/^PANEL_CLAVE=.*$/m', $linea, $env, 1, $veces);
            file_put_contents(base_path('.env'), $veces ? $nuevo : rtrim($env).PHP_EOL.$linea.PHP_EOL);
            $this->info('Clave guardada.');
        } else {
            $this->line($linea);
        }

        return self::SUCCESS;
    }
}
