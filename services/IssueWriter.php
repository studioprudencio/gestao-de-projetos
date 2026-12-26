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
    private function drawings(array $input,array $previous,array $properties):array {
        if(!array_key_exists('PRANCHAS RELACIONADAS',$input))return $properties;
        $project=($input[IssueWrite::PROJECT]??$previous[IssueWrite::PROJECT]??[])[0]??'';
        if(!in_array($project,array_column($this->repo->catalog('projects'),'id'),true))throw new InvalidArgumentException('Projeto inválido para pranchas.');
        if(!is_string($input['PRANCHAS RELACIONADAS']))throw new InvalidArgumentException('Códigos inválidos.');
        $codes=preg_split('/[,;\r\n]+/u',$input['PRANCHAS RELACIONADAS']);
        $codes=array_values(array_unique(array_filter(array_map(static fn($s)=>strtoupper(trim($s)),$codes),static fn($s)=>$s!=='')));
        if(count($codes)>100)throw new InvalidArgumentException('Máximo de 100 pranchas.');
        foreach($codes as $code)if(strlen($code)>250)throw new InvalidArgumentException('Código de prancha muito longo.');
        $lock=fopen(sys_get_temp_dir().'/sp-drawings-'.hash('sha256',$project).'.lock','c');
        if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Não foi possível bloquear cadastro.');
        try{
            $existing=$this->repo->drawings($project);$ids=[];
            foreach($codes as $code){
                $id=null;foreach($existing as $row)if(strtoupper(trim($row['name']))===$code){$id=$row['id'];break;}
                if(!$id){$p=$this->client->request('POST','/pages',['parent'=>['type'=>'data_source_id','data_source_id'=>ProjectRepository::DRAWINGS],'properties'=>['Código da prancha'=>['title'=>[['text'=>['content'=>$code]]]],'Projeto'=>['relation'=>[['id'=>$project]]]]]);$id=$p['id'];}
                $ids[]=['id'=>$id];
            }
            $properties['PRANCHAS RELACIONADAS']=['relation'=>$ids];
            return $properties;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public function create(array $input):array {
        $properties=IssueWrite::encode(array_diff_key($input,['PRANCHAS RELACIONADAS'=>true]),$this->repo->schema(),$this->catalogs($input),[],true);
        $properties=$this->drawings($input,[],$properties);
        return $this->result($this->client->request('POST','/pages',['parent'=>['type'=>'data_source_id','data_source_id'=>$this->source],'properties'=>$properties]));
    }
    public function edit(string $id,string $expected,array $input,bool $confirmMove=false):array {
        $p=$this->page($id,$expected);$previous=[];
        foreach($p['properties']??[] as $k=>$v){
            if(($v['type']??'')==='relation'&&!empty($v['has_more'])&&array_key_exists($k,$input))throw new InvalidArgumentException('Relação extensa: atualização bloqueada até paginação completa.');
            $previous[$k]=notion_value($v);
        }
        if(isset($input[IssueWrite::PROJECT])&&$input[IssueWrite::PROJECT]!==($previous[IssueWrite::PROJECT]??[])&&!$confirmMove)throw new InvalidArgumentException('Confirme a mudança de projeto.');
        $properties=IssueWrite::encode(array_diff_key($input,['PRANCHAS RELACIONADAS'=>true]),$this->repo->schema(),$this->catalogs($input),$previous);
        if(isset($input[IssueWrite::PROJECT])&&$input[IssueWrite::PROJECT]!==($previous[IssueWrite::PROJECT]??[])&& !empty($previous['PRANCHAS RELACIONADAS'])&&!array_key_exists('PRANCHAS RELACIONADAS',$input))throw new InvalidArgumentException('Revise as pranchas antes de mudar o projeto.');
        $properties=$this->drawings($input,$previous,$properties);
        if(!$properties)return $this->result($p);
        $this->page($id,$expected);
        return $this->result($this->client->request('PATCH','/pages/'.$id,['properties'=>$properties]));
    }
    public function archive(string $id,string $expected,bool $confirmed,bool $restore=false,bool $delete=false):array {
        if(!$confirmed)throw new InvalidArgumentException('Confirmação obrigatória.');
        $this->page($id,$expected);
        return $this->result($this->client->request('PATCH','/pages/'.$id,$delete?['in_trash'=>true]:['properties'=>['ARQUIVADO'=>['checkbox'=>!$restore]]]));
    }
}
