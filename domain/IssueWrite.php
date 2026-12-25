<?php
declare(strict_types=1);
final class IssueWrite {
    public const PROJECT='🧭 Projetos';
    public const NORMS='📝 Normas e Leis | Biblioteca';
    public const TYPES=['REQUISITO'=>'title','DESCRIÇÃO'=>'rich_text','ENCAMINHAMENTO'=>'rich_text','TIPO'=>'select','STATUS'=>'select','PRIORIDADE'=>'select','ETAPA'=>'select','CATEGORIA'=>'multi_select','DISCIPLINA'=>'multi_select','LOCAL (CATEGORIA)'=>'multi_select','PAVIMENTO'=>'multi_select','Redator'=>'relation','Responsável'=>'relation',self::PROJECT=>'relation',self::NORMS=>'relation','PRAZO'=>'date','Link'=>'url'];
    public static function uuid($id):string {
        if(!is_string($id)||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',$id))throw new InvalidArgumentException('ID inválido.');
        return strtolower($id);
    }
    public static function encode(array $input,array $schema,array $catalogs,array $previous=[],bool $create=false):array {
        if($create)$input+=['TIPO'=>'PENDENCIA','STATUS'=>'PENDENTE','PRIORIDADE'=>'MÉDIA'];
        $out=[];
        foreach($input as $key=>$value){
            $type=self::TYPES[$key]??null;
            if(!$type||($schema[$key]['type']??null)!==$type)throw new InvalidArgumentException('Propriedade não autorizada ou incompatível: '.$key);
            if(in_array($type,['title','rich_text'],true)){
                if(!is_string($value)||strlen($value)>6000||($type==='title'&&trim($value)===''))throw new InvalidArgumentException('Texto inválido.');
                $chunks=preg_split('//u',$value,-1,PREG_SPLIT_NO_EMPTY);
                if($chunks===false)throw new InvalidArgumentException('Texto inválido.');
                $parts=[];foreach(array_chunk($chunks,1000) as $chunk)$parts[]=['text'=>['content'=>implode('',$chunk)]];
                $out[$key]=[$type=>$parts];
            }elseif($type==='select'){
                if(!is_string($value)||!in_array($value,$schema[$key]['options']??[],true))throw new InvalidArgumentException('Opção inválida: '.$key);
                $out[$key]=['select'=>['name'=>$value]];
            }elseif($type==='multi_select'||$type==='relation'){
                if(!is_array($value)||array_values($value)!==$value||count($value)>100)throw new InvalidArgumentException('Lista inválida.');
                $items=[];foreach($value as $v){
                    if($type==='relation'){
                        $v=self::uuid($v);
                        if(!in_array($v,$catalogs[$key]??[],true)&&!in_array($v,$previous[$key]??[],true))throw new InvalidArgumentException('Vínculo não autorizado: '.$key);
                        $items[$v]=['id'=>$v];
                    }else{
                        if(!is_string($v)||!in_array($v,$schema[$key]['options']??[],true))throw new InvalidArgumentException('Opção inválida: '.$key);
                        $items[$v]=['name'=>$v];
                    }
                }
                if(($key==='Redator'&&count($items)>1)||($key===self::PROJECT&&count($items)!==1))throw new InvalidArgumentException('Cardinalidade inválida.');
                $out[$key]=[$type=>array_values($items)];
            }elseif($type==='date'){
                if($value!==null&&$value!==''&&(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||!checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))))throw new InvalidArgumentException('Data inválida.');
                $out[$key]=['date'=>$value?['start'=>$value]:null];
            }elseif($type==='url'){
                if($value!==null&&$value!==''&&(!is_string($value)||!filter_var($value,FILTER_VALIDATE_URL)||!in_array(parse_url($value,PHP_URL_SCHEME),['http','https'],true)))throw new InvalidArgumentException('URL inválida.');
                $out[$key]=['url'=>$value?:null];
            }
        }
        if($create&&(!isset($out['REQUISITO'])||!isset($out[self::PROJECT])))throw new InvalidArgumentException('Projeto e título obrigatórios.');
        if(isset($input['STATUS'])){
            if(($schema['DATA CONCLUSÃO']['type']??null)!=='date')throw new InvalidArgumentException('Campo de conclusão incompatível.');
            $date=$input['STATUS']==='CONCLUÍDO'?($previous['DATA CONCLUSÃO']??''):null;
            if($input['STATUS']==='CONCLUÍDO'&&!$date)$date=(new DateTimeImmutable('now',new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
            $out['DATA CONCLUSÃO']=['date'=>$date?['start'=>$date]:null];
        }
        return $out;
    }
}
