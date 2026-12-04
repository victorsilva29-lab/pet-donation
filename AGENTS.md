# Instruções do projeto

- O sistema usa PHP 8.5, Laravel 13, SQLite e PHPUnit.
- Siga os padrões dos arquivos próximos e preserve as rotas, nomes de campos e regras de adoção.
- Mantenha senhas, tokens, bancos de dados e arquivos enviados por usuários fora do Git.
- Antes de concluir mudanças em PHP, execute `vendor/bin/pint --dirty --format agent` e os testes relacionados com `vendor/bin/phpunit`.
- Escreva comentários novos em português e só os mantenha quando explicarem uma decisão que não esteja clara no código.
- As instruções e skills locais de desenvolvimento ficam em `codex-local/skills`; essa pasta não faz parte do aplicativo publicado.
