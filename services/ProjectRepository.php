<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/domain/NotionProperties.php';
final class ProjectRepository {
    private NotionClient $client;private array $config;
    public function __construct(NotionClient $client,array $config){$this->client=$client;$this->config=$config;}
    public function catalog(string $kind):array {
        $keys=['projects'=>'NOTION_PROJECTS_DATA_SOURCE_ID','norms'=>'NOTION_NORMS_DATA_SOURCE_ID','collaborators'=>'NOTION_COLLABORATORS_DATA_SOURCE_ID'];
        if(!isset($keys[$kind]))throw new InvalidArgumentException('Catálogo inválido.');
        $filter=$kind==='collaborators'?['property'=>'Status','select'=>['equals'=>'ATIVO']]:($kind==='projects'?['property'=>'Status','status'=>['equals'=>'Em Andamento']]:[]);
        $pages=$this->client->query($this->config[$keys[$kind]],$filter);
        $rows=array_map(static fn($p)=>['id'=>$p['id'],'name'=>notion_label($p)],$pages);
        usort($rows,static fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));return $rows;
    }
    public const DRAWINGS='44217525-4125-813d-b679-000bc68f6ad8';
    public function drawings(string $project):array {
        $rows=[];
        foreach($this->client->query(self::DRAWINGS,['property'=>'Projeto','relation'=>['contains'=>$project]]) as $p){
            $rows[]=['id'=>$p['id'],'name'=>notion_label($p)];
        }return $rows;
    }
    public function issues():array {
        $allowed=['ARQUIVADO','REQUISITO','TIPO','STATUS','PRIORIDADE','DISCIPLINA','CATEGORIA','ETAPA','PRANCHAS RELACIONADAS','LOCAL (CATEGORIA)','PAVIMENTO','Redator','Responsável','DESCRIÇÃO','DATA','DATA APONTAMENTO','PRAZO','DATA CONCLUSÃO','ENCAMINHAMENTO','Link','IMAGENS','🧭 Projetos','📝 Normas e Leis | Biblioteca'];
        $rows=[];$drawingNames=[];
        foreach($this->client->query(self::DRAWINGS) as $drawing)$drawingNames[$drawing['id']]=notion_label($drawing);
        foreach($this->client->query($this->config['NOTION_ISSUES_DATA_SOURCE_ID']) as $page){
            $row=['id'=>$page['id'],'last_edited_time'=>$page['last_edited_time']??null];
            foreach($allowed as $key)if(isset($page['properties'][$key]))$row[$key]=notion_value($page['properties'][$key]);
            if(is_array($row['PRANCHAS RELACIONADAS']??null))$row['PRANCHAS RELACIONADAS']=implode(', ',array_map(static fn($id)=>$drawingNames[$id]??$id,$row['PRANCHAS RELACIONADAS']));
            $rows[]=$row;
        }return $rows;
    }
    public function schema():array {
        $data=$this->client->request('GET','/data_sources/'.$this->config['NOTION_ISSUES_DATA_SOURCE_ID']);
        $out=[];foreach($data['properties']??[] as $name=>$p){$type=$p['type']??'';$out[$name]=['type'=>$type,'options'=>array_column($p[$type]['options']??[],'name')];}return $out;
    }
}
