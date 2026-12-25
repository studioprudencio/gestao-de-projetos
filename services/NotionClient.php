<?php
declare(strict_types=1);
final class NotionClient {
    private string $token;
    public function __construct(string $token){$this->token=$token;}
    public function request(string $method,string $path,?array $body=null):array {
        if(!preg_match('~^/[a-zA-Z0-9/_-]+$~',$path))throw new InvalidArgumentException('Caminho inválido.');
        $ch=curl_init('https://api.notion.com/v1'.$path);
        $headers=['Authorization: Bearer '.$this->token,'Notion-Version: 2025-09-03','Content-Type: application/json'];
        curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false]);
        if($body!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR));
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($raw===false||$status<200||$status>=300)throw new RuntimeException('Falha na API Notion (HTTP '.$status.').');
        return json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    }
    public function query(string $id,array $filter=[],array $sorts=[]):array {
        $rows=[];$cursor=null;
        do{$body=['page_size'=>100];if($filter)$body['filter']=$filter;if($sorts)$body['sorts']=$sorts;if($cursor)$body['start_cursor']=$cursor;
            $data=$this->request('POST','/data_sources/'.$id.'/query',$body);
            $rows=array_merge($rows,$data['results']??[]);$cursor=$data['next_cursor']??null;
            if(count($rows)>10000)throw new RuntimeException('Limite de consulta excedido.');
        }while(!empty($data['has_more'])&&$cursor);
        return $rows;
    }
}
