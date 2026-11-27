<?php

/**
 * Test-only, minimal pure-PHP stand-in for yaml_parse() of ext-yaml.
 *
 * It only understands flat "key: value" documents (what the plugin.yml files used in the tests are made of), with
 * integers, floats, booleans and quoted / unquoted strings. It is NEVER defined when the real extension is available.
 */

declare(strict_types=1);

if(!function_exists('yaml_parse')){
    /** @return array<string, mixed>|false */
    function yaml_parse(string $input) : array|false{
        $result = [];
        foreach(preg_split('/\R/', $input) as $line){
            $line = trim($line);
            if($line === '' || $line === '---' || $line === '...' || str_starts_with($line, '#')){
                continue;
            }
            if(!preg_match('/^([A-Za-z0-9_-]+):\s*(.*)$/', $line, $m)){
                return false;
            }
            $value = $m[2];
            if(preg_match('/^(["\'])(.*)\1$/', $value, $q)){
                $result[$m[1]] = $q[2];
            }elseif(preg_match('/^-?\d+$/', $value)){
                $result[$m[1]] = (int) $value;
            }elseif(is_numeric($value)){
                $result[$m[1]] = (float) $value;
            }elseif($value === 'true' || $value === 'false'){
                $result[$m[1]] = $value === 'true';
            }else{
                $result[$m[1]] = $value;
            }
        }
        return $result;
    }
}
