---
title: Como funciona
description: A ordem das etapas, como os nomes são formados, quanto dura cada espera e o que acontece em uma falha.
---

# Como funciona

## Criação {/* #creation */}

O `create` confere a configuração e segue esta ordem. Cada etapa espera a anterior ficar pronta no Forge:

1. Cria o banco de dados.
2. Cria o usuário, com uma senha aleatória de 32 caracteres e acesso só a esse banco.
3. Cria o site, ligado ao branch, e espera o Forge cloná-lo.
4. Atualiza o [arquivo de ambiente](../guides/environment-variables.md) e espera o Forge gravá-lo.
5. Grava o [script de deploy](../guides/deploy-script.md).
6. Pede o certificado e espera ele ficar ativo.
7. Liga o deploy por push.
8. Inicia o primeiro deploy.

As etapas 6 e 7 dependem da configuração.

## Nomes {/* #names */}

Tudo vem do nome do branch:

| | Regra | `feat/HU-482_login` |
| --- | --- | --- |
| Slug | Cada grupo de símbolos vira um hífen, em minúsculas, até 63 caracteres | `feat-hu-482-login` |
| Domínio | `{branch}.{base}` | `feat-hu-482-login.review.example.com` |
| Banco e usuário | Prefixo e slug, com sublinhados, até 32 caracteres | `review_feat_hu_482_login` |

O MySQL limita o nome de um usuário a 32 caracteres. Um nome maior é cortado e recebe um código curto calculado a partir do slug, para que dois branches longos não dividam o mesmo banco: `feat/abcdefghijklmnopqrstu` usa `review_feat_abcdefghijklm_779e39`.

:::warning[Atenção]
Branches que só diferem em símbolos ou em maiúsculas têm o mesmo slug. `feat/login` e `feat-login` apontam para o mesmo ambiente.
:::

## Falhas {/* #failures */}

Quando uma etapa falha, o site, o usuário e o banco que já tinham sido criados são apagados, e o erro original é mostrado. Se uma dessas remoções também falhar, as outras acontecem mesmo assim, e a falha vai para o log.

O `destroy` funciona do mesmo jeito: tenta remover os três e depois informa o que sobrou. Um recurso que não existe mais conta como removido.

## Esperas {/* #waits */}

O Forge responde antes de terminar o trabalho, então o pacote pergunta de novo até o recurso ficar pronto:

| Recurso | Limite |
| --- | --- |
| Banco e usuário | 2,5 minutos cada |
| Site | 5 minutos |
| Arquivo de ambiente | 20 segundos |
| Domínio | 5 minutos |
| Certificado | 5 minutos |

Passado o limite, a criação falha e é desfeita. Defina o tempo máximo do job do pipeline acima disso; 20 minutos bastam.

## Erros da API {/* #errors-of-the-api */}

Chamadas recusadas por excesso de requisições (429) são repetidas, até três tentativas. Erros do servidor também são repetidos, menos ao criar algo: a requisição pode ter funcionado, e repeti-la criaria um recurso duplicado.

## Logs

Cada operação é registrada em `storage/logs/forge-test-branches-AAAA-MM-DD.log`, com o branch, o domínio e os IDs. Os arquivos ficam guardados por 14 dias.
