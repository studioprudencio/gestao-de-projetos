export const schema={
'TIPO':['PENDENCIA','REQUISITO | CLIENTE','REQUISITO | REGULAMENTAR'],
'STATUS':['PENDENTE','EM ANDAMENTO','AGUARDANDO CONFIRMAÇÃO','CONCLUÍDO'],
'PRIORIDADE':['ALTA','MÉDIA','BAIXA'],
'DISCIPLINA':['ARQ','AVAC','ELE','EST','GÁS','HID','INC','INT','PAI','PPCI','TOP'],
'CATEGORIA':['DIMENSIONAMENTO','PROGRAMA','ILUMINAÇÃO E VENTILAÇÃO','LAYOUT','ZONEAMENTO','MODELAGEM','FACHADA','MATERIALIDADE','DOCUMENTAÇÃO','PAISAGISMO','COMPATIBILIZAÇÃO'],
'ETAPA':['CP','EP','PL','AP','PB','EX','DT'],
'LOCAL (CATEGORIA)':['CIRCULAÇÃO','INFRAESTRUTURA','APOIO','TODOS','COMERCIAL (LOJA ÂNCORA)','ESTACIONAMENTO','FACHADAS','COMERCIAL (LOJAS)','BASE','APARTAMENTOS','ÁREAS COMUNS'],
'PAVIMENTO':['TODOS','SUBSOLO','TÉRREO','TIPO A','ROOFTOP','VOL. SUPERIOR'],
'Redator':['Pessoa teste A','Pessoa teste B'],'Responsável':['Pessoa teste A','Pessoa teste B'],'Normas e Leis':['Norma teste A','Norma teste B'],'IMAGENS':['Com imagem','Sem imagem']};
export const multi=new Set(['DISCIPLINA','CATEGORIA','LOCAL (CATEGORIA)','PAVIMENTO','Responsável','Normas e Leis']);
export const fields=['REQUISITO',...Object.keys(schema),'DESCRIÇÃO','PRANCHAS RELACIONADAS','DATA APONTAMENTO','PRAZO','DATA CONCLUSÃO','ENCAMINHAMENTO','Link'];
export const projects=['Projeto teste A','Projeto teste B','Projeto teste C'];
export const today=()=>new Date().toLocaleDateString('sv-SE');
export function blank(project){return {id:crypto.randomUUID(),project,REQUISITO:'Novo apontamento',TIPO:'PENDENCIA',STATUS:'PENDENTE',PRIORIDADE:'MÉDIA','DATA APONTAMENTO':today(),images:[]}}
export function update(record,key,value){record[key]=value;if(key==='STATUS'&&value==='CONCLUÍDO'&&!record['DATA CONCLUSÃO'])record['DATA CONCLUSÃO']=today();}
export function matches(record,key,values){if(!values.length)return true;const val=key==='IMAGENS'?(record.images.length?'Com imagem':'Sem imagem'):record[key];return values.some(v=>Array.isArray(val)?val.includes(v):schema[key]?val===v:String(val||'').toLowerCase().includes(v.toLowerCase()));}
export function batch(record,key,value,op){const old=record[key]||[];update(record,key,multi.has(key)?op==='Adicionar'?[...new Set([...old,value])]:op==='Remover'?old.filter(v=>v!==value):[value]:value);}
