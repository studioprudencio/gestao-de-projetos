<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/domain/IssueWrite.php';
final class IssueConflict extends RuntimeException {}
final class IssueWriter {
    private NotionClient $client;private ProjectRepository $repo;private string $source;
    public function __construct(NotionClient $client,ProjectRepository $repo,array $config){
        $this->client=$client;$this->repo=$repo;$this->source=$config['NOTION_ISSUES_DATA_SOURCE_ID'];
        if($this->source!=='44017525-4125-81bf-847a-000b5c37defe')throw new RuntimeException('Banco não autorizado.');
    }
    private function catalogs(array $input):array {
        $map=[IssueWrite::PROJECT=>'projects',IssueWrite::NORMS=>'norms','Redator'=>'collaborators','Responsável'=>'collaborators'];$cache=[];$out=[];
        foreach($map as $key=>$kind)if(array_key_exists($key,$input)){
            if(!isset($cache[$kind]))$cache[$kind]=array_column($this->repo->catalog($kind),'id');
            $out[$key]=$cache[$kind];
        }return $out;
    }
    private function page(string $id,string $expected):array {
        $id=IssueWrite::uuid($id);$p=$this->client->request('GET','/pages/'.$id);
        if(($p['parent']['data_source_id']??null)!==$this->source||!empty($p['archived'])||!empty($p['in_trash']))throw new InvalidArgumentException('Registro fora do banco autorizado.');
        if($expected===''||($p['last_edited_time']??null)!==$expected)throw new IssueConflict('Registro alterado; recarregue antes de salvar.');
        return $p;
    }
    private function result(array $p):array{return ['id'=>$p['id'],'last_edited_time'=>$p['last_edited_time']??null];}
    public function create(array $input):array {
        $properties=IssueWrite::encode($input,$this->repo->schema(),$this->catalogs($input),[],true);
        return $this->result($this->client->request('POST','/pages',['parent'=>['type'=>'data_source_id','data_source_id'=>$this->source],'properties'=>$properties]));
    }
    public function edit(string $id,string $expected,array $input,bool $confirmMove=false):array {
        $p=$this->page($id,$expected);$previous=[];
        foreach($p['properties']??[] as $k=>$v){
            if(($v['type']??'')==='relation'&&!empty($v['has_more'])&&array_key_exists($k,$input))throw new InvalidArgumentException('Relação extensa: atualização bloqueada até paginação completa.');
            $previous[$k]=notion_value($v);
        }
        if(isset($input[IssueWrite::PROJECT])&&$input[IssueWrite::PROJECT]!==($previous[IssueWrite::PROJECT]??[])&&!$confirmMove)throw new InvalidArgumentException('Confirme a mudança de projeto.');
        $properties=IssueWrite::encode($input,$this->repo->schema(),$this->catalogs($input),$previous);
        if(!$properties)return $this->result($p);
        $this->page($id,$expected);
        return $this->result($this->client->request('PATCH','/pages/'.$id,['properties'=>$properties]));
    }
    public function archive(string $id,string $expected,bool $confirmed):array {
        if(!$confirmed)throw new InvalidArgumentException('Confirmação obrigatória.');
        $this->page($id,$expected);
        return $this->result($this->client->request('PATCH','/pages/'.$id,['in_trash'=>true]));
    }
}
