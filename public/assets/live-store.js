import {notionApi} from './notion-api.js';
import {notionWrite} from './notion-write.js';
import {appendImages,removeImage} from './notion-images.js';
const PROJECT='🧭 Projetos',NORMS='📝 Normas e Leis | Biblioteca';
const relations={Redator:'collaborators',Responsável:'collaborators','Normas e Leis':'norms'};
export async function loadNotion(){
 const [projects,norms,collaborators,raw,schema]=await Promise.all([notionApi.projects(),notionApi.norms(),notionApi.collaborators(),notionApi.issues(),notionApi.schema()]);
 const catalogs={projects,norms,collaborators};
 const labels=(kind,ids)=>ids.map(id=>catalogs[kind].find(x=>x.id===id)?.name??('Vínculo histórico · '+id));
 // IDs são mantidos separadamente para não confundir homônimos.
 const records=raw.map(r=>({...r,'DATA APONTAMENTO':(r['DATA APONTAMENTO']||r.DATA||'').slice(0,10),project:(r[PROJECT]||[])[0]||'',Redator:(r.Redator||[])[0]||'',Responsável:r.Responsável||[],'Normas e Leis':r[NORMS]||[],images:(r.IMAGENS||[]).filter(x=>typeof x==='string'&&x.startsWith('https://')),REQUISITO:r.REQUISITO||'Sem título'}));
 const options={};for(const [key,value] of Object.entries(schema))if(['select','multi_select'].includes(value.type))options[key]=value.options;
 for(const [key,kind] of Object.entries(relations))options[key]=catalogs[kind].map(x=>x.id);
 return {records,catalogs,options,labels,schema};
}
export function toNotionFields(record,keys){
 const out={};for(const key of keys){const v=record[key];if(key==='project')out[PROJECT]=[v];else if(key==='Redator')out[key]=v?[v]:[];else if(key==='Normas e Leis')out[NORMS]=v||[];else if(v!==undefined)out[key]=v;}return out;
}
export const liveActions={create:record=>notionWrite.create(toNotionFields(record,['project','REQUISITO','DATA APONTAMENTO','DATA CONCLUSÃO','TIPO','STATUS','PRIORIDADE','DESCRIÇÃO','DISCIPLINA','ETAPA','PAVIMENTO','Redator'])),edit:(record,keys,confirmMove=false)=>notionWrite.edit(record.id,record.last_edited_time,toNotionFields(record,keys),confirmMove),archive:record=>notionWrite.archive(record.id,record.last_edited_time,true),appendImages,removeImage};
