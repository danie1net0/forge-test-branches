---
title: Solução de problemas
description: O que cada erro significa e como resolver, da conexão ao webhook.
---

# Solução de problemas

Comece por estes dois:

```bash
php artisan forge-test-branches:test-connection
tail -f storage/logs/forge-test-branches-*.log
```

## Conexão {/* #connection */}

### `Forge API token not configured`

O comando não recebeu `FORGE_API_TOKEN`.

- Na sua máquina, confira o `.env` e rode `php artisan config:clear`.
- No GitLab CI, veja se a variável está marcada como **protegida**: essas não chegam a branches comuns.
- No GitHub Actions, veja se o pull request vem de um fork, que não recebe segredos.

### 401 ou 403 {/* #401-or-403 */}

O token é inválido, expirou ou não tem um dos [escopos](./forge-setup.md#api-token). Tokens da primeira versão da API do Forge também são recusados.

### 404

A organização ou o servidor está errado, ou o servidor é de outra organização. `FORGE_ORGANIZATION` é o slug do endereço, e não o nome que aparece na tela.

## Criação {/* #creation */}

### `Invalid git provider`, ou o site não consegue clonar o repositório {/* #invalid-git-provider-or-the-site-cant-clone-the-repository */}

Confira `FORGE_GIT_PROVIDER`, cujo padrão é `gitlab`, e se esse provedor está conectado no Forge. O branch já precisa estar no repositório remoto.

### `The name has already been taken`

Há um banco ou um usuário com esse nome no servidor, sem um site correspondente. Isso acontece quando um site é apagado à mão no Forge. Apague lá também o banco e o usuário, e crie o ambiente de novo.

### `Timeout waiting for…`

O Forge demorou mais do que o [limite](./reference/how-it-works.md#waits). O que tinha sido criado foi removido, então você pode rodar o comando de novo. Se repetir, veja a carga do servidor e os eventos no Forge.

### O certificado falha {/* #the-certificate-fails */}

O Let's Encrypt precisa abrir o endereço. Veja se o registro curinga aponta para o servidor:

```bash
dig +short qualquer.review.example.com
```

Para seguir sem HTTPS enquanto resolve, defina `FORGE_SSL_ENABLED=false`.

### `Branch name contains invalid characters`

O script de deploy aceita letras sem acento, números, `/`, `_`, `-` e `.`. Renomeie o branch.

## O ambiente subiu, mas algo está errado {/* #the-environment-is-up-but-something-is-wrong */}

### O site mostra um erro logo depois da criação {/* #the-site-shows-an-error-right-after-the-creation */}

O primeiro deploy provavelmente ainda está rodando, ou falhou. Acompanhe na página do site, no Forge.

### A página abre sem estilos {/* #the-page-opens-without-styles */}

O [script padrão](./guides/deploy-script.md#your-own-script) não compila o front-end. Acrescente `npm ci` e `npm run build` em um script seu.

### Uma variável está vazia {/* #a-variable-is-empty */}

`{env:NOME}` lê o processo que roda o `create`. Veja se `NOME` existe no pipeline, com exatamente esse nome.

### Uma mudança na configuração não teve efeito {/* #a-change-in-the-configuration-had-no-effect */}

O arquivo de ambiente só é gravado na criação, e o script de deploy, só na criação e com o `update-script`. Veja [Alterar depois](./guides/environment-variables.md#changing-them-later).

## Webhook

| Resposta | Significado | O que fazer |
| --- | --- | --- |
| 200, `Event ignored` | Não é um push nem uma remoção | Nada, a não ser que o evento marcado esteja errado |
| 200, `Not a branch deletion` | Um push comum, ou o botão de teste do GitLab | Nada |
| 200, `Environment not found` | O branch não tinha ambiente | Nada |
| 401 | O segredo é diferente, ou falta a assinatura | Use o mesmo valor dos dois lados |
| 403 | `FORGE_WEBHOOK_SECRET` está vazio na aplicação | Defina o valor e limpe o cache de configuração |
| 404 | A rota não existe | Veja abaixo |
| 500 | O pacote não está configurado, ou o Forge recusou a remoção | Leia o log do pacote |

No caso do 404, veja se `FORGE_WEBHOOK_ENABLED` não está em `false` e limpe os caches:

```bash
php artisan config:clear
php artisan route:clear
php artisan route:list --path=forge-test-branches
```

## Órfãos {/* #orphans */}

### `Could not fetch remote branches`

O `git ls-remote` falhou. A máquina precisa do git e de permissão para ler o repositório, por HTTPS ou SSH. Nada é removido nesse caso.

### Um ambiente não aparece na lista {/* #an-environment-isnt-in-the-list */}

A lista mostra os sites cujo endereço corresponde ao domínio e ao padrão atuais. Se você mudou `FORGE_REVIEW_DOMAIN`, os mais antigos ficam de fora: volte ao valor anterior para vê-los.

## Ainda com problema {/* #still-stuck */}

Abra uma [issue](https://github.com/danie1net0/forge-test-branches/issues) com a versão do pacote, o comando e o trecho do log, sem tokens nem senhas.
