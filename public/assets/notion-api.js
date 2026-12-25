// Adaptador de leitura; ainda não conectado ao frontend demonstrativo.
async function read(route){const response=await fetch('api/index.php?route='+encodeURIComponent(route),{cache:'no-store',credentials:'same-origin'});const body=await response.json();if(!response.ok)throw new Error(body.error||'Falha na consulta');return body.data??body;}
export const notionApi={health:()=>read('health'),projects:()=>read('projects'),norms:()=>read('norms'),collaborators:()=>read('collaborators'),issues:()=>read('issues'),schema:()=>read('schema')};
