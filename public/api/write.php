<?php
declare(strict_types=1);
// Endpoint experimental: habilitação explícita local antes de qualquer escrita.
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function reply(int $status,array $body):void{http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$host=$_SERVER['HTTP_HOST']??'';
$local=in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)&&in_array($host,['127.0.0.1:8080','localhost:8080'],true);
$secure=in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true);
$hosted=$host==='projetos.studioprudencio.com.br'&&$secure&&($_SERVER['REMOTE_USER']??'')==='miguel';
if(!$local&&!$hosted)reply(403,['error'=>'Acesso autenticado via HTTPS obrigatório.']);
$origin=($hosted?'https://':'http://').$host;
if(($_SERVER['HTTP_ORIGIN']??'')!==$origin||($_SERVER['HTTP_X_APP_REQUEST']??'')!=='1')reply(403,['error'=>'Origem não autorizada.']);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')reply(405,['error'=>'Método inválido.']);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')reply(415,['error'=>'JSON obrigatório.']);
$root=dirname(__DIR__,2);
$env=is_file($root.'/.env')?parse_ini_file($root.'/.env',false,INI_SCANNER_RAW):[];
if(($env['ENABLE_NOTION_WRITES']??'')!=='1')reply(403,['error'=>'Gravação desabilitada.']);
require_once $root.'/config/bootstrap.php';require_once $root.'/services/NotionClient.php';require_once $root.'/services/ProjectRepository.php';require_once $root.'/services/IssueWriter.php';
try{
    $raw=file_get_contents('php://input',false,null,0,131073);
    if($raw===false||strlen($raw)>131072)reply(413,['error'=>'Requisição muito grande.']);
    $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($data))throw new InvalidArgumentException('Requisição inválida.');
    $config=app_config();$client=new NotionClient($config['NOTION_TOKEN']);$writer=new IssueWriter($client,new ProjectRepository($client,$config),$config);
    $action=$data['action']??'';$fields=$data['fields']??[];
    if(!is_array($fields))throw new InvalidArgumentException('Campos inválidos.');
    switch($action){
        case 'create':$result=$writer->create($fields);break;
        case 'edit':$result=$writer->edit((string)($data['id']??''),(string)($data['expected']??''),$fields,($data['confirmMove']??false)===true);break;
        case 'restore':case 'delete':case 'archive':$result=$writer->archive((string)($data['id']??''),(string)($data['expected']??''),($data['confirmed']??false)===true,$action==='restore',$action==='delete');break;
        default:throw new InvalidArgumentException('Operação inválida.');
    }reply(200,['data'=>$result]);
}catch(IssueConflict $e){reply(409,['error'=>$e->getMessage()]);}
catch(InvalidArgumentException $e){reply(422,['error'=>$e->getMessage()]);}
catch(JsonException $e){reply(400,['error'=>'JSON inválido.']);}
catch(Throwable $e){reply(502,['error'=>'Falha de gravação. Consulte o registro antes de tentar novamente.']);}
