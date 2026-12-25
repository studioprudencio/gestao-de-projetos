<?php
declare(strict_types=1);
function app_config(): array {
    $path=dirname(__DIR__).'/.env';
    $env=is_file($path)?parse_ini_file($path,false,INI_SCANNER_RAW):[];
    if(!is_array($env)) throw new RuntimeException('Configuração inválida.');
    $keys=['NOTION_TOKEN','NOTION_ISSUES_DATA_SOURCE_ID','NOTION_PROJECTS_DATA_SOURCE_ID','NOTION_NORMS_DATA_SOURCE_ID','NOTION_COLLABORATORS_DATA_SOURCE_ID'];
    $out=[];
    foreach($keys as $key){$out[$key]=trim((string)($env[$key]??''));if($out[$key]==='')throw new RuntimeException('Configuração ausente.');}
    foreach(array_slice($keys,1) as $key)if(!preg_match('/^[a-f0-9-]{36}$/i',$out[$key]))throw new RuntimeException('Identificador inválido.');
    if($out['NOTION_ISSUES_DATA_SOURCE_ID']!=='44017525-4125-81bf-847a-000b5c37defe')throw new RuntimeException('Banco de escrita não autorizado.');
    return $out;
}
