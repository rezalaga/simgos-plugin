<?php

$dir = dirname(__DIR__) . "/be";
if (is_dir($dir)) {
    if (isset($loader) && $loader) {
        $loader->setPsr4('MonitoringOrderEresep\\', $dir);
    }
}

$currentDir = dirname(dirname(__FILE__));
$baseDir = dirname($currentDir);
if (is_dir($baseDir . "/plugins/monitoring-order-eresep")) {
    if (isset($loader) && $loader) {
        $loader->setPsr4('MonitoringOrderEresep\\', $baseDir . "/plugins/monitoring-order-eresep");
    }
}

/**
 * Configuration file generated for Monitoring Order E-Resep Plugin
 */
return [
    'MonitoringOrderEresep'
];
