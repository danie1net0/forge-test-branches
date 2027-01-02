## [2.2.3](https://github.com/danie1net0/forge-test-branches/compare/v2.2.2...v2.2.3) (2027-01-02)


### Bug Fixes

* accept digits and lowercase letters in {env:VAR} placeholders ([6a482d6](https://github.com/danie1net0/forge-test-branches/commit/6a482d63aeed04fde05e8d4532acc9b623fec8b5))
* add the review stage to an empty list and keep export in the environment file ([b873a74](https://github.com/danie1net0/forge-test-branches/commit/b873a749f5c018bb6ab79bbd0b8eee73a3250858))
* add the review stage whenever the pipeline lacks it ([c50c5fc](https://github.com/danie1net0/forge-test-branches/commit/c50c5fc3287487947d24e310c0a69597597d8c4c))
* find databases that older versions named with a long prefix ([cc68170](https://github.com/danie1net0/forge-test-branches/commit/cc681705e45d3592e52ae6a7a6ccf85570adb17f))
* keep comments and blank lines in the remote environment file ([7190f78](https://github.com/danie1net0/forge-test-branches/commit/7190f782aedde8a8550ecc90134f793e842ee64a))
* keep the comment after a replaced environment variable ([03de5bc](https://github.com/danie1net0/forge-test-branches/commit/03de5bcb11567343373b51831ffba127803c4183))

## [2.2.2](https://github.com/danie1net0/forge-test-branches/compare/v2.2.1...v2.2.2) (2027-01-02)


### Bug Fixes

* use the default SSL options when they are null ([1c669d7](https://github.com/danie1net0/forge-test-branches/commit/1c669d765d4a39df251c4f450ba8a838ca914ec5))

## [2.2.1](https://github.com/danie1net0/forge-test-branches/compare/v2.2.0...v2.2.1) (2026-12-31)


### Bug Fixes

* keep live environments when destroying orphans ([e73cb8e](https://github.com/danie1net0/forge-test-branches/commit/e73cb8e793ea2738a980c6cb0a990ba20faba36c))

# [2.2.0](https://github.com/danie1net0/forge-test-branches/compare/v2.1.0...v2.2.0) (2026-12-28)


### Bug Fixes

* **tooling:** corrige Rector e detecção de merge no pre-commit ([478a638](https://github.com/danie1net0/forge-test-branches/commit/478a6387bf5787ca764b0f468f25d22f949101e1))


### Features

* **deps:** adiciona PHP 8.6 e remove Laravel 11 ([556d989](https://github.com/danie1net0/forge-test-branches/commit/556d9894c552fa098a48e4a3d160b58f0f603e6d))

# [2.1.0](https://github.com/danie1net0/forge-test-branches/compare/v2.0.0...v2.1.0) (2026-09-15)


### Bug Fixes

* **env:** coloca aspas em valores do .env que o phpdotenv recusa ([f9ee497](https://github.com/danie1net0/forge-test-branches/commit/f9ee497fffe6479279b153086fd25af60172ff36))
* **env:** evita que phpdotenv interprete $ nos valores gravados ([893e957](https://github.com/danie1net0/forge-test-branches/commit/893e957dd26393821dad7af9c420b2ecb223cd7b))
* **env:** remove a crase da lista de caracteres que exigem aspas ([a657e5e](https://github.com/danie1net0/forge-test-branches/commit/a657e5e52c37af2667bd023bc5f4c63f272054d2))
* **env:** substitui quebra de linha por espaço nos valores gravados ([d1ac378](https://github.com/danie1net0/forge-test-branches/commit/d1ac378589b8bfa6043e5eb8f7fca0d74dda9ed2))
* **sites:** envia campos de domínio exigidos na criação do site ([5a17dad](https://github.com/danie1net0/forge-test-branches/commit/5a17dade68ad6e574cd19268439be4f10600523b))
* **ssl:** corrige a emissão do certificado Let's Encrypt ([879bd54](https://github.com/danie1net0/forge-test-branches/commit/879bd54ce6918a6de6f75d6ed34d3f74ab112313))


### Features

* **ssl:** permite configurar o tipo de chave do certificado Let's Encrypt ([db3b127](https://github.com/danie1net0/forge-test-branches/commit/db3b1279f5bc10c7308ef3715902006e6eabe34e))

# [2.0.0](https://github.com/danie1net0/forge-test-branches/compare/v1.11.0...v2.0.0) (2026-09-15)


### Bug Fixes

* **forge:** corrige achados da revisão automática do PR ([5b65228](https://github.com/danie1net0/forge-test-branches/commit/5b65228609ab9156c6565da5eb3557c78deda07b))
* **forge:** corrige achados da segunda revisão da migração v2 ([f11c99c](https://github.com/danie1net0/forge-test-branches/commit/f11c99cae5396334d4b84ceec503b796a3eb86b5))
* **forge:** corrige achados da terceira revisão automática do PR ([8d39d9c](https://github.com/danie1net0/forge-test-branches/commit/8d39d9c0b66a90f8e8068b9d5175a608802fa861))


* feat(forge)!: migra pacote para a API v2 do Laravel Forge ([571d3f7](https://github.com/danie1net0/forge-test-branches/commit/571d3f720187b2e64f3f5d28373e1d7913796fed))


### BREAKING CHANGES

* token novo com os escopos da v2, variável
FORGE_ORGANIZATION obrigatória, FORGE_PROJECT_TYPE usa os tipos de
site da v2, e a API pública do client (construtor do ForgeClient/
ForgeConnector, DTOs, métodos de SiteResource) mudou. Veja a seção
"Upgrading from 1.x" do README para o passo a passo.

# [1.11.0](https://github.com/danie1net0/forge-test-branches/compare/v1.10.1...v1.11.0) (2026-03-30)


### Features

* **deps:** add Saloon v4 support ([620711f](https://github.com/danie1net0/forge-test-branches/commit/620711fb07b38ab22c6f50fc086d4164ebbb28e9))

## [1.10.1](https://github.com/danie1net0/forge-test-branches/compare/v1.10.0...v1.10.1) (2026-03-30)


### Bug Fixes

* **ci:** re-add Laravel 13 to test matrix ([30d816b](https://github.com/danie1net0/forge-test-branches/commit/30d816b38040236c4d75e8394b1f64eea8bd5b88))
* **ci:** remove Laravel 13 from test matrix until deps support it ([d552c48](https://github.com/danie1net0/forge-test-branches/commit/d552c483dc42127424d56d9f0a1eded64eb7936f))

# [1.10.0](https://github.com/danie1net0/forge-test-branches/compare/v1.9.2...v1.10.0) (2026-03-20)


### Features

* adiciona compatibilidade com PHP 8.5 e Laravel 13 ([d0867c9](https://github.com/danie1net0/forge-test-branches/commit/d0867c9cb0ab46d9b79695c1d569044ef8b21803))

## [1.9.2](https://github.com/danie1net0/forge-test-branches/compare/v1.9.1...v1.9.2) (2026-03-19)


### Bug Fixes

* **forge:** aguarda provisionamento do Forge antes de configurar ambiente ([52dab13](https://github.com/danie1net0/forge-test-branches/commit/52dab1396dcaf2bef0a7f5b413db1149464c4f8e))
* **security:** corrige vulnerabilidades de segurança ([d55758b](https://github.com/danie1net0/forge-test-branches/commit/d55758be1287f5322f83e91f0b9097f72f371e97))

## [1.9.1](https://github.com/danie1net0/forge-test-branches/compare/v1.9.0...v1.9.1) (2026-03-19)


### Bug Fixes

* corrige bug do --force, hook, docs e stub do GitLab CI ([7d2e689](https://github.com/danie1net0/forge-test-branches/commit/7d2e689b285c122baee030ecc2a4b72cd62b2399))

# [1.9.0](https://github.com/danie1net0/forge-test-branches/compare/v1.8.1...v1.9.0) (2026-03-18)


### Features

* **commands:** exibe status real dos ambientes na listagem padrão ([2692339](https://github.com/danie1net0/forge-test-branches/commit/26923391b395f13de38cc608123a24f3e99698b7))

## [1.8.1](https://github.com/danie1net0/forge-test-branches/compare/v1.8.0...v1.8.1) (2026-03-18)


### Bug Fixes

* **ci:** corrige falhas de PHPStan e workflow de testes ([72a676d](https://github.com/danie1net0/forge-test-branches/commit/72a676dd4bbbbcc8d78cc9fa31222ffe46692157))

# [1.8.0](https://github.com/danie1net0/forge-test-branches/compare/v1.7.0...v1.8.0) (2026-03-18)


### Features

* **commands:** adiciona comando para listar ambientes de review ([7bd31d6](https://github.com/danie1net0/forge-test-branches/commit/7bd31d69bd42fe0b17b6687266c331a28b49661a))

# [1.7.0](https://github.com/danie1net0/forge-test-branches/compare/v1.6.0...v1.7.0) (2026-03-18)


### Features

* **logging:** adiciona canal de log dedicado para eventos do pacote ([8dafaab](https://github.com/danie1net0/forge-test-branches/commit/8dafaab013611cae619304066e8ee766ba1afefc))
* **logging:** adiciona logs de diagnóstico em todo o fluxo do webhook ([8d4b688](https://github.com/danie1net0/forge-test-branches/commit/8d4b68861b0c3284b5e69afa78b403226efb3bcc))

# [1.6.0](https://github.com/danie1net0/forge-test-branches/compare/v1.5.0...v1.6.0) (2026-01-07)


### Bug Fixes

* **phpstan:** use count() function instead of method ([55c0d71](https://github.com/danie1net0/forge-test-branches/commit/55c0d7110d56fbdb572c223a2182e0d6b09bf5ae))


### Features

* **commands:** add test-connection command for debugging ([0781dbb](https://github.com/danie1net0/forge-test-branches/commit/0781dbb7e8d29e5a1c9de579be15bffcc14f7b07))

# [1.5.0](https://github.com/danie1net0/forge-test-branches/compare/v1.4.1...v1.5.0) (2026-01-06)


### Bug Fixes

* **phpstan:** adiciona type hint em CreateComposerAuthCommand ([ef6391f](https://github.com/danie1net0/forge-test-branches/commit/ef6391f5489d0ec84d43db7b70c4dd6aa198ca2e))


### Features

* **deploy:** exporta COMPOSER_AUTH automaticamente do .env ([b5b546e](https://github.com/danie1net0/forge-test-branches/commit/b5b546e26fae6238a53b93675a16ebc1b608f096))

## [1.4.1](https://github.com/danie1net0/forge-test-branches/compare/v1.4.0...v1.4.1) (2026-01-05)


### Bug Fixes

* **config:** detecta repositório automaticamente do GitLab CI ([8cbf205](https://github.com/danie1net0/forge-test-branches/commit/8cbf205ef291f7e63a07086d18fd0617dc7c6ee1))

# [1.4.0](https://github.com/danie1net0/forge-test-branches/compare/v1.3.0...v1.4.0) (2026-01-05)


### Features

* **env:** add flexible environment variable management ([f3ed5c7](https://github.com/danie1net0/forge-test-branches/commit/f3ed5c7141ac1c0caefd2be3f744d8603ee6729b))

# [1.3.0](https://github.com/danie1net0/forge-test-branches/compare/v1.2.0...v1.3.0) (2026-01-05)


### Features

* **ssl:** add automatic SSL certificate support with Let's Encrypt ([92ca75a](https://github.com/danie1net0/forge-test-branches/commit/92ca75aa5f2a5bad1c08326eda23cbb65e4f1dcb))

# [1.2.0](https://github.com/danie1net0/forge-test-branches/compare/v1.1.10...v1.2.0) (2026-01-05)


### Bug Fixes

* **commands:** replace else with early return in DebugRequestCommand ([9a2ad2a](https://github.com/danie1net0/forge-test-branches/commit/9a2ad2a69b0065a33a08651901d792f8284a204a))
* **deploy:** wait for repository installation before updating script ([81461ae](https://github.com/danie1net0/forge-test-branches/commit/81461ae96bb3ea4fad14f6c08f0cb7575186c5df))
* **tests:** add type hints to callback parameters ([a8e0e94](https://github.com/danie1net0/forge-test-branches/commit/a8e0e947daeba0dc11de1cf7bfe3680471f14ffd))


### Features

* **commands:** add update-script command to update deploy script ([d151a7e](https://github.com/danie1net0/forge-test-branches/commit/d151a7e555e4bc63344cc6ed4dbcd0d50f215d02))

## [1.1.10](https://github.com/danie1net0/forge-test-branches/compare/v1.1.9...v1.1.10) (2026-01-02)


### Bug Fixes

* **deploy:** usar git fetch + reset ao invés de pull para evitar conflitos ([9c7b144](https://github.com/danie1net0/forge-test-branches/commit/9c7b144fa599e943e590be84d60ce7d43ed73229))

## [1.1.9](https://github.com/danie1net0/forge-test-branches/compare/v1.1.8...v1.1.9) (2026-01-02)


### Bug Fixes

* **api:** excluir campos nulos dos DTOs para compatibilidade com Forge API ([893d432](https://github.com/danie1net0/forge-test-branches/commit/893d43284e7e86d5f52f5e742bcec66cd64f3d8a))

## [1.1.8](https://github.com/danie1net0/forge-test-branches/compare/v1.1.7...v1.1.8) (2026-01-02)


### Bug Fixes

* **database:** truncar nome do banco para respeitar limite de 32 caracteres ([eb7e69b](https://github.com/danie1net0/forge-test-branches/commit/eb7e69b32cf4d1d7f60c4ca09942daf88f986fb8))

## [1.1.7](https://github.com/danie1net0/forge-test-branches/compare/v1.1.6...v1.1.7) (2026-01-02)


### Bug Fixes

* **forge-api:** rename user field to name in CreateDatabaseUserData ([7fe209e](https://github.com/danie1net0/forge-test-branches/commit/7fe209e1639bbad322fb70e0dd2ae35da90dcfbd))

## [1.1.6](https://github.com/danie1net0/forge-test-branches/compare/v1.1.5...v1.1.6) (2026-01-02)


### Bug Fixes

* **saloon:** use HasJsonBody trait for proper Content-Type header ([a03fe83](https://github.com/danie1net0/forge-test-branches/commit/a03fe8321740f4b673bee3b46d004ddddee13021))

## [1.1.5](https://github.com/danie1net0/forge-test-branches/compare/v1.1.4...v1.1.5) (2026-01-02)


### Bug Fixes

* **saloon:** restore Content-Type header in connector ([4a02c62](https://github.com/danie1net0/forge-test-branches/commit/4a02c6269b214814ffc31dbef972292ad7ef859d))

## [1.1.4](https://github.com/danie1net0/forge-test-branches/compare/v1.1.3...v1.1.4) (2026-01-02)


### Bug Fixes

* **saloon:** remove duplicate Content-Type header from connector ([ee101b2](https://github.com/danie1net0/forge-test-branches/commit/ee101b2057968e4042d9e07914b9d16c77fcc213))

## [1.1.3](https://github.com/danie1net0/forge-test-branches/compare/v1.1.2...v1.1.3) (2026-01-02)


### Bug Fixes

* **saloon:** initialize body in constructor for all requests ([2061387](https://github.com/danie1net0/forge-test-branches/commit/206138731be048801fc91df093fc1004391b2e71))

## [1.1.2](https://github.com/danie1net0/forge-test-branches/compare/v1.1.1...v1.1.2) (2026-01-01)


### Bug Fixes

* **forge-api:** remove user/password fields from CreateDatabaseData ([4b33d97](https://github.com/danie1net0/forge-test-branches/commit/4b33d97eb276164c64f96cd7f5238dafb71e7af1))

## [1.1.1](https://github.com/danie1net0/forge-test-branches/compare/v1.1.0...v1.1.1) (2025-12-31)


### Bug Fixes

* **forge-api:** corrigir criação de usuário de banco de dados ([51ae735](https://github.com/danie1net0/forge-test-branches/commit/51ae735414a5c6e2e8e149a3c79f992b16cd6339))

# [1.1.0](https://github.com/danie1net0/forge-test-branches/compare/v1.0.0...v1.1.0) (2025-12-31)


### Features

* add branch patterns, database seeding and github webhook support ([20ea81c](https://github.com/danie1net0/forge-test-branches/commit/20ea81cda1b448a37a66f7a2c1e6e7575ac7e144))

# 1.0.0 (2025-12-29)


### Features

* implement review environment creation on Laravel Forge ([458a5fb](https://github.com/danie1net0/forge-test-branches/commit/458a5fbf5affa7036ca7bc383ab585638dcd8520))

# 1.0.0 (2025-12-27)

### Bug Fixes

- caret for installing carbon dependency on windows workflow now escaped correctly ([3843528](https://github.com/danie1net0/package-forge-test-branches/commit/38435288dcf6c8bbec0680604b2c792b6fdb64c5))
- change branch reference from `master` to `main` ([aae91fe](https://github.com/danie1net0/package-forge-test-branches/commit/aae91fe6ae600f7e9d19ff55bdaa0a316e4a0716))
- **ci:** use caret version constraint for testbench ([d689d1f](https://github.com/danie1net0/package-forge-test-branches/commit/d689d1fd513ff9727094f64819da75211e394bb6))
- **deps:** add PHP 8.3 and Laravel 10 compatibility ([9fa7eca](https://github.com/danie1net0/package-forge-test-branches/commit/9fa7eca936e81d8e06f35d9706d8b6836f371758))
- **migration:** fixed a small missing semicolon ([b455fe6](https://github.com/danie1net0/package-forge-test-branches/commit/b455fe6df670d7877c8456679a1072d0315274e5))
- phpstan/extension-installer dependency version ([b2fb840](https://github.com/danie1net0/package-forge-test-branches/commit/b2fb840466aed8d586c9dc734d364fb442e4d33a))
- prevent start script timeout ([a071991](https://github.com/danie1net0/package-forge-test-branches/commit/a07199141ce910f4a8e8327f5f2bd4751ae287b8))

### Features

- add comprehensive code quality tooling ([d20d89c](https://github.com/danie1net0/package-forge-test-branches/commit/d20d89c567ee48277253efeb30de30567345ca16))

# Changelog

All notable changes to `forge-test-branches` will be documented in this file.
