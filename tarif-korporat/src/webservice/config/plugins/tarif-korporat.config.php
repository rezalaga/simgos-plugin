<?php

$dir = dirname(__DIR__) . "/be";
if (is_dir($dir)) {
    if (isset($loader) && $loader) {
        $loader->setPsr4('TarifKorporat\\', $dir);
    }
}

$currentDir = dirname(dirname(__FILE__));
$baseDir = dirname($currentDir);
if (is_dir($baseDir . "/plugins/tarif-korporat")) {
    if (isset($loader) && $loader) {
        $loader->setPsr4('TarifKorporat\\', $baseDir . "/plugins/tarif-korporat");
    }
}

return [
    'TarifKorporat',
];
