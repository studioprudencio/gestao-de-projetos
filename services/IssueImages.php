<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/domain/IssueWrite.php';
final class IssueImages {
    private NotionClient $client;private string $token;private string $source;
    public function __construct(NotionClient $client,array $config){$this->client=$client;$this->token=$config['NOTION_TOKEN'];$this->source=$config['NOTION_ISSUES_DATA_SOURCE_ID'];if($this->source!=='44017525-4125-81bf-847a-000b5c37defe')throw new RuntimeException('Banco não autorizado.');}
    private function page(string $id,string $expected):array {
        $p=$this->client->request('GET','/pages/'.IssueWrite::uuid($id));
        if(($p['parent']['data_source_id']??null)!==$this->source||!empty($p['in_trash'])||!empty($p['archived']))throw new InvalidArgumentException('Registro não autorizado.');
        if($expected===''||($p['last_edited_time']??null)!==$expected)throw new IssueConflict('Registro alterado; recarregue antes de salvar.');
        if(($p['properties']['IMAGENS']['type']??null)!=='files')throw new RuntimeException('Propriedade de imagens incompatível.');
        return $p;
    }
    private function existing(array $p):array {
        $out=[];foreach($p['properties']['IMAGENS']['files']??[] as $f){
            $type=$f['type']??'';$name=$f['name']??'Imagem';
            if(!in_array($type,['file','external','file_upload'],true)||!isset($f[$type]))throw new RuntimeException('Anexo incompatível; operação bloqueada.');
            $data=$f[$type];unset($data['expiry_time']);
            $out[]=['name'=>$name,'type'=>$type,$type=>$data];
        }return $out;
    }
    public function append(string $id,string $expected,array $file):array {
        $p=$this->page($id,$expected);$existing=$this->existing($p);
        if(count($existing)>=100)throw new InvalidArgumentException('Limite de anexos atingido.');
        $tmp=$file['tmp_name']??'';
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($tmp))throw new InvalidArgumentException('Upload inválido.');
        $size=filesize($tmp);if(!$size||$size>5*1024*1024)throw new InvalidArgumentException('Limite inicial: 5 MiB por imagem.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
        if(!$ext||!getimagesize($tmp))throw new InvalidArgumentException('Formato de imagem não aceito.');
        $name='captura-'.bin2hex(random_bytes(8)).'.'.$ext;
        $upload=$this->client->request('POST','/file_uploads',['mode'=>'single_part','filename'=>$name,'content_type'=>$mime]);
        $uploadId=IssueWrite::uuid($upload['id']??null);
        $ch=curl_init('https://api.notion.com/v1/file_uploads/'.$uploadId.'/send');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->token,'Notion-Version: 2025-09-03'],CURLOPT_POSTFIELDS=>['file'=>new CURLFile($tmp,$mime,$name)],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>60,CURLOPT_FOLLOWLOCATION=>false]);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($raw===false||$status<200||$status>=300)throw new RuntimeException('Falha no envio da imagem.');
        $sent=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(($sent['status']??'')!=='uploaded')throw new RuntimeException('Upload ainda não confirmado.');
        $this->page($id,$expected);
        $existing[]=['name'=>$name,'type'=>'file_upload','file_upload'=>['id'=>$uploadId]];
        $updated=$this->client->request('PATCH','/pages/'.$id,['properties'=>['IMAGENS'=>['files'=>$existing]]]);
        return ['id'=>$id,'last_edited_time'=>$updated['last_edited_time']??null,'images'=>notion_value($updated['properties']['IMAGENS']??[])];
    }
    public function remove(string $id,string $expected,int $index,bool $confirmed):array {
        if(!$confirmed)throw new InvalidArgumentException('Confirmação obrigatória.');
        $p=$this->page($id,$expected);$files=$this->existing($p);
        if(!isset($files[$index]))throw new InvalidArgumentException('Imagem não encontrada.');
        array_splice($files,$index,1);$this->page($id,$expected);
        $updated=$this->client->request('PATCH','/pages/'.$id,['properties'=>['IMAGENS'=>['files'=>$files]]]);
        return ['id'=>$id,'last_edited_time'=>$updated['last_edited_time']??null,'images'=>notion_value($updated['properties']['IMAGENS']??[])];
    }
}
