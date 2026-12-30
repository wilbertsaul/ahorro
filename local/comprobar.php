<?php

// Sintaxis simple a proposito: debe poder ejecutarse tambien en versiones antiguas de PHP.
$falta = array();
if (PHP_VERSION_ID < 80300) {
    $falta[] = 'PHP 8.3 o superior (tienes '.PHP_VERSION.')';
}
foreach (array('ctype', 'curl', 'dom', 'fileinfo', 'mbstring', 'openssl', 'pdo_sqlite', 'tokenizer') as $e) {
    if (! extension_loaded($e)) {
        $falta[] = 'la extension '.$e;
    }
}
if ($falta) {
    echo 'No se puede iniciar. Falta: '.implode(', ', $falta).'.'.PHP_EOL.'PHP usado: '.PHP_BINARY.PHP_EOL;
    exit(1);
}
echo 'PHP '.PHP_VERSION.' listo.'.PHP_EOL;
