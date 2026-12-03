<?php

declare(strict_types=1);

require dirname(__DIR__) . "/vendor/presentkim/pmmp-test-utils/bootstrap.php";

if(!extension_loaded('yaml')){
    // Test-only stand-in for yaml_parse() of ext-yaml, see the file for its limits
    require __DIR__ . '/polyfill/yaml.php';
}
