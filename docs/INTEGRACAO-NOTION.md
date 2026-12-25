# Integração Notion — etapa de leitura

Requer PHP 7.4+ com cURL e JSON (preferir versão PHP suportada). Copiar `.env.example` para `.env` na raiz e preencher NOTION_TOKEN localmente. Nunca enviar o token ao chat ou Git. Executar `php -S 127.0.0.1:8080 -t public`.

## Rotas GET
Base: http://127.0.0.1:8080/api/index.php?route=
- health: PHP, cURL e modo somente leitura; não confirma conexão Notion.
- projects: IDs e títulos dos projetos.
- norms: IDs e títulos das normas.
- collaborators: IDs e nomes de colaboradores ATIVO.
- issues: propriedades permitidas dos apontamentos de teste.
- schema: tipos e opções das propriedades.

## Validação pendente
Executar lint PHP, testar health e as cinco consultas com o token local, conferir nomes exatos das relações e paginação, limites, URLs temporárias de imagens e compatibilidade da versão Notion 2025-09-03. Testar acesso sem token, origem/host inválidos e métodos não GET. A consulta de colaboradores limita os campos devolvidos ao frontend, mas a API Notion pode retornar propriedades adicionais ao backend; avaliar filter_properties por IDs. Não registrar respostas integrais. O frontend continua usando mocks; notion-api.js é um adaptador ainda não conectado. Não há gravação, upload remoto, retry de rate limit, detecção de conflitos ou testes executados. Implementar escrita somente após validação, com lista de propriedades permitidas, validação de relações e pertencimento ao banco de testes, confirmação de operações e tratamento de falhas. Não publicar em hospedagem compartilhada nesta fase.
