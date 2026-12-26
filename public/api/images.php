<?php
declare(strict_types=1);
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
$root=dirname(__DIR__,2);$env=is_file($root.'/.env')?parse_ini_file($root.'/.env',false,INI_SCANNER_RAW):[];
if(($env['ENABLE_NOTION_WRITES']??'')!=='1')reply(403,['error'=>'Gravação desabilitada.']);
require_once $root.'/config/bootstrap.php';require_once $root.'/services/NotionClient.php';require_once $root.'/services/ProjectRepository.php';require_once $root.'/services/IssueWriter.php';require_once $root.'/services/IssueImages.php';
try{
    $config=app_config();$service=new IssueImages(new NotionClient($config['NOTION_TOKEN']),$config);
    $id=IssueWrite::uuid($_POST['id']??null);$expected=(string)($_POST['expected']??'');
    if(($_POST['action']??'')==='append')$result=$service->append($id,$expected,$_FILES['image']??[]);
    elseif(($_POST['action']??'')==='remove'){
        $index=filter_var($_POST['index']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if($index===false)throw new InvalidArgumentException('Índice inválido.');
        $result=$service->remove($id,$expected,$index,($_POST['confirmed']??'')==='1');
    }else throw new InvalidArgumentException('Operação inválida.');
    reply(200,['data'=>$result]);
}catch(IssueConflict $e){reply(409,['error'=>$e->getMessage()]);}
catch(InvalidArgumentException $e){reply(422,['error'=>$e->getMessage()]);}
catch(Throwable $e){reply(502,['error'=>'Falha na operação de imagem. Consulte o registro antes de repetir.']);}
