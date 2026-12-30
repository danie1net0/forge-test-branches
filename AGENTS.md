# Regras do projeto

Pacote Laravel público que cria ambientes de teste a partir de branches no Laravel Forge, pela API v2. É compatível com
as versões do PHP e do Laravel declaradas no `composer.json`.

## Checagem

- `composer check` precisa passar antes de todo push. Ele roda o lint, a análise estática, o Rector e os testes.
- Código novo ou alterado sai com 100% das linhas e dos branches cobertos, medidos com o Sonda
  (`composer test:coverage`), e sem mutante sobrevivente (`composer test:mutation`, que exige PCOV ou Xdebug).
- Os dois comandos medem o pacote inteiro e ainda falham por causa de código antigo. Eles entram no `composer check` e
  no CI quando o pacote chegar a 100%.
- Não passar `--processes` ao `composer test:mutation`: a opção chega ao processo de cada mutante, que falha e conta
  como mutante morto.

## Código

- O código precisa funcionar na menor versão do Laravel suportada. Atributos que só existem no Laravel 13, como
  `#[Signature]`, ficam de fora enquanto o pacote aceitar versões anteriores.
- Todo arquivo PHP declara `strict_types=1`. Parâmetros, retornos e propriedades são tipados, e a visibilidade é
  explícita.
- Toda classe tem teste próprio, em `tests/Unit/` ou `tests/Feature/`, no mesmo caminho que ela tem em `src/`.
- Sem `else`, sem `if` aninhado e sem nome abreviado.
- Array montado dentro de método nunca é devolvido como literal: declarar vazio e compor por atribuição
  (`$items[] = ...` ou `$map['key'] = ...`). Arquivos de config e de lang seguem como literal.
- A API do Forge é acessada só pelo Saloon, em `src/Integrations/Forge/`: um request por endpoint, agrupados em
  resources.
- Dados entre camadas passam por DTOs do `spatie/laravel-data`, em `src/Data/`.

## Idioma

- Código, comentários, mensagens dos comandos e descrições de teste em inglês.
- `README.md` e `README.en.md` em inglês, `README.pt-BR.md` em português e `README.es.md` em espanhol, atualizados na
  mesma mudança.

## Git

- Branch principal: `master`.
- Commits em inglês, em Conventional Commits: o semantic-release calcula a versão e escreve o `CHANGELOG.md` a partir
  deles. `feat` e `fix` publicam versão a cada push na `master`; `chore`, `test`, `docs` e `refactor` não publicam.
