<?php
declare(strict_types=1);
function notion_text(array $property):string {
    $parts=$property[$property['type']??'']??[];
    if(!is_array($parts))return '';
    return implode('',array_map(static fn($x)=>(string)($x['plain_text']??$x['text']['content']??''),$parts));
}
function notion_value(array $p){
    switch($p['type']??''){
        case 'title':case 'rich_text':return notion_text($p);
        case 'select':return $p['select']['name']??'';
        case 'multi_select':return array_column($p['multi_select']??[],'name');
        case 'relation':return array_column($p['relation']??[],'id');
        case 'date':return $p['date']['start']??'';
        case 'created_time':return $p['created_time']??'';
        case 'checkbox':return (bool)($p['checkbox']??false);
        case 'url':return $p['url']??'';
        case 'files':return array_values(array_filter(array_map(static fn($f)=>$f['file']['url']??$f['external']['url']??null,$p['files']??[])));
        default:return null;
    }
}
function notion_label(array $page):string {
    foreach($page['properties']??[] as $p)if(($p['type']??'')==='title')return notion_text($p);
    return '';
}
