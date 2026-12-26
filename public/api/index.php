<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(int $status,array $body):void{http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$host=$_SERVER['HTTP_HOST']??'';
$local=in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)&&in_array($host,['127.0.0.1:8080','localhost:8080'],true);
$secure=in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true);
$authenticated=($_SERVER['REMOTE_USER']??'')==='miguel';
$hosted=$host==='projetos.studioprudencio.com.br'&&$secure&&$authenticated;
if(!$local&&!$hosted)respond(403,['error'=>'Acesso autenticado via HTTPS obrigatório.']);
$origin=($hosted?'https://':'http://').$host;
if(isset($_SERVER['HTTP_ORIGIN'])&&$_SERVER['HTTP_ORIGIN']!==$origin)respond(403,['error'=>'Origem não autorizada.']);
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')respond(405,['error'=>'Somente leitura nesta etapa.']);
require_once dirname(__DIR__,2).'/config/bootstrap.php';
require_once dirname(__DIR__,2).'/services/NotionClient.php';
require_once dirname(__DIR__,2).'/services/ProjectRepository.php';
try{
    $route=$_GET['route']??'health';
    if($route==='health')respond(200,['ok'=>true,'php'=>PHP_VERSION,'curl'=>extension_loaded('curl'),'mode'=>'read-only']);
    $config=app_config();$repo=new ProjectRepository(new NotionClient($config['NOTION_TOKEN']),$config);
    switch($route){
        case 'projects':case 'norms':case 'collaborators':respond(200,['data'=>$repo->catalog($route)]);break;
        case 'drawings':
            $project=(string)($_GET['project']??'');
            if(!in_array($project,array_column($repo->catalog('projects'),'id'),true))respond(422,['error'=>'Projeto inválido.']);
            respond(200,['data'=>$repo->drawings($project)]);break;
        case 'issues':respond(200,['data'=>$repo->issues()]);break;
        case 'schema':respond(200,['data'=>$repo->schema()]);break;
        default:respond(404,['error'=>'Rota não encontrada.']);
    }
}catch(Throwable $e){respond(502,['error'=>'Não foi possível consultar o Notion. Verifique configuração, permissões e conexão.']);}
