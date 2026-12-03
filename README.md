# zeroday

Portal de notícias de segurança ofensiva (hacking, invasões, CTF, bug bounty).
WordPress + MySQL em Docker, no padrão dos projetos OKN (sem a infra completa de
homolog/CI — só banco + WordPress, como lab local).

## Subir

```bash
./lazystart.sh
```

O script sobe os containers, instala o WordPress via wp-cli, ativa o tema
`zeroday` e popula categorias + posts de exemplo. Idempotente: se o site já
está instalado, só sobe os containers.

- Site: http://localhost:8098
- Admin: http://localhost:8098/wp-admin — usuário `admin`, senha `zeroday@local`
  (lab local; trocar se expor a porta)

## Estrutura

- `docker-compose.yml` / `.env` — web (wordpress:php8.2-apache), database
  (mysql:8.0) e wpcli (profile `cli`)
- `www/` — raiz do WordPress (o core é baixado pela imagem oficial no primeiro up)
- `www/wp-content/themes/zeroday/` — tema custom (front-page, template-parts,
  assets/css)
- `db/` — dumps .sql aqui são importados na primeira criação do volume do banco

## wp-cli

```bash
docker compose run --rm wpcli option get blogname
```

## Bot de notícias (`bot/`)

Agregador RSS em Python: varre feeds de segurança (THN, BleepingComputer,
Krebs, SANS ISC, PortSwigger, CTFtime), classifica por editoria via
palavras-chave e publica via REST API **só título + resumo curto + link pra
fonte** (agregador com atribuição — nunca a matéria inteira). Dedupe por GUID
em `bot/state.json`.

```bash
cd bot
.venv/bin/python feeder.py           # publica
.venv/bin/python feeder.py --dry-run # só lista
.venv/bin/python feeder.py --draft   # publica como rascunho
```

Credenciais em `bot/.env` (application password; exige
`WP_ENVIRONMENT_TYPE=local` no wp-config pra funcionar via http). Pra rodar
de hora em hora: `crontab -e` →
`0 * * * * cd ~/Documents/jobs/zeroday/bot && .venv/bin/python feeder.py`

## Anúncios (AdSense)

Slots prontos: topo da home, in-feed entre seções e no fim do single. Sem
conta configurada mostram placeholder. Pra ativar:

```bash
docker compose run --rm wpcli wp option update zeroday_adsense_client "ca-pub-XXXX"
```

(opcional: `zeroday_adsense_slot_home|infeed|single`). Em produção, publicar
também o `ads.txt` na raiz do domínio.

## SEO

No tema (`inc/seo.php`): meta description, Open Graph/Twitter cards, JSON-LD
(NewsArticle no single, WebSite+SearchAction na home), feed links. O core já
dá title-tag, canonical e `/wp-sitemap.xml`. Permalinks `/%category%/%postname%/`.
