# Execução local — frontend demonstrativo

Pré-requisito: PHP CLI instalado (a confirmar no computador). Na raiz do repositório, execute `php -S 127.0.0.1:8080 -t public` e abra `http://127.0.0.1:8080/`. Não abrir index.html diretamente pelo sistema de arquivos: os módulos JS precisam de HTTP. Não publicar o servidor de desenvolvimento.

Nenhum token é necessário nesta fase. Os 24 registros, projetos, colaboradores, normas e desenho são fictícios. Alterações e imagens ficam em memória e são perdidas ao recarregar.

## Verificação pendente
- Confirmar carregamento sem erros no console e navegação nos três painéis.
- Testar filtros de todas as propriedades, seleção e edição em lote, datas de conclusão e herança de contexto.
- Testar Ctrl+V e seleção de múltiplas imagens, zoom e troca de imagens.
- Refinar tabela real, agrupamento, ordenação, vistas salvas, painéis redimensionáveis/recolhíveis, modo revisão 70/30, remoção de imagens, duplicação e arquivamento.
- Implementar backend PHP e adaptador Notion, autenticação da integração, validação de origem e entradas, paginação, upload, conflitos, persistência e tratamento de falhas.

Nenhum teste de execução foi realizado nesta etapa. Não marcar M01/M02 como concluídos até validar. Não incluir credenciais ou dados reais no Git.
