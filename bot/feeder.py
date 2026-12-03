#!/usr/bin/env python3
"""
zeroday feeder — agregador de notícias de segurança.

Varre feeds RSS, classifica por editoria e publica no WordPress via REST API
como agregador: título original + resumo curto + link pra fonte (nunca a
matéria inteira). Dedupe por GUID em state.json.

Uso:
    python feeder.py            # publica
    python feeder.py --dry-run  # só mostra o que publicaria
    python feeder.py --draft    # publica como rascunho (curadoria manual)

Config de acesso em bot/.env (WP_URL, WP_USER, WP_APP_PASSWORD).
"""

import argparse
import html
import json
import re
import sys
from pathlib import Path

import feedparser
import requests

BASE_DIR = Path(__file__).resolve().parent
STATE_FILE = BASE_DIR / "state.json"
ENV_FILE = BASE_DIR / ".env"

MAX_POR_FEED = 5          # por rodada, pra não inundar o site
RESUMO_MAX = 280          # chars de resumo (trecho curto, com atribuição)
TIMEOUT = 20

# name: nome exibido como fonte · url: feed RSS · categoria: editoria padrão
FEEDS = [
    {"name": "The Hacker News", "url": "https://feeds.feedburner.com/TheHackersNews", "categoria": "vulnerabilidades"},
    {"name": "BleepingComputer", "url": "https://www.bleepingcomputer.com/feed/", "categoria": "invasoes"},
    {"name": "Krebs on Security", "url": "https://krebsonsecurity.com/feed/", "categoria": "invasoes"},
    {"name": "SANS ISC", "url": "https://isc.sans.edu/rssfeed.xml", "categoria": "vulnerabilidades"},
    {"name": "PortSwigger Research", "url": "https://portswigger.net/research/rss", "categoria": "bug-bounty"},
    {"name": "CTFtime", "url": "https://ctftime.org/event/list/upcoming/rss/", "categoria": "ctf"},
]

# Palavras-chave (minúsculas) → editoria. Primeira que bater vence.
CLASSIFICACAO = [
    ("ctf", ["ctf", "capture the flag", "wargame", "ctftime"]),
    ("bug-bounty", ["bug bounty", "bugbounty", "hackerone", "bugcrowd", "intigriti", "bounty"]),
    ("invasoes", ["breach", "ransomware", "hacked", "hack of", "stolen", "leak", "phishing",
                  "malware", "botnet", "attack", "compromised", "extortion", "stealer"]),
    ("vulnerabilidades", ["cve-", "vulnerability", "vulnerabilities", "zero-day", "0-day",
                          "patch", "flaw", "exploit", "rce", "security update", "advisory"]),
]


def carregar_env() -> dict:
    if not ENV_FILE.exists():
        sys.exit(f"ERRO: {ENV_FILE} não existe. Crie com WP_URL, WP_USER e WP_APP_PASSWORD.")
    env = {}
    for linha in ENV_FILE.read_text().splitlines():
        linha = linha.strip()
        if linha and not linha.startswith("#") and "=" in linha:
            chave, valor = linha.split("=", 1)
            env[chave.strip()] = valor.strip()
    faltando = {"WP_URL", "WP_USER", "WP_APP_PASSWORD"} - env.keys()
    if faltando:
        sys.exit(f"ERRO: faltam no .env: {', '.join(sorted(faltando))}")
    return env


def carregar_state() -> set:
    if STATE_FILE.exists():
        return set(json.loads(STATE_FILE.read_text()))
    return set()


def salvar_state(vistos: set) -> None:
    STATE_FILE.write_text(json.dumps(sorted(vistos), indent=1))


def limpar_texto(texto_html: str) -> str:
    """Remove tags e entidades; devolve texto puro."""
    texto = re.sub(r"<[^>]+>", " ", texto_html or "")
    texto = html.unescape(texto)
    return re.sub(r"\s+", " ", texto).strip()


def classificar(titulo: str, resumo: str, padrao: str) -> str:
    texto = f"{titulo} {resumo}".lower()
    for slug, palavras in CLASSIFICACAO:
        if any(p in texto for p in palavras):
            return slug
    return padrao


class WordPress:
    def __init__(self, env: dict):
        self.base = env["WP_URL"].rstrip("/") + "/wp-json/wp/v2"
        self.auth = (env["WP_USER"], env["WP_APP_PASSWORD"])
        self._cats: dict[str, int] = {}

    def categoria_id(self, slug: str) -> int:
        if slug not in self._cats:
            r = requests.get(f"{self.base}/categories", params={"slug": slug},
                             auth=self.auth, timeout=TIMEOUT)
            r.raise_for_status()
            dados = r.json()
            if not dados:
                raise RuntimeError(f"categoria '{slug}' não existe no WP")
            self._cats[slug] = dados[0]["id"]
        return self._cats[slug]

    def publicar(self, titulo: str, conteudo: str, excerpt: str,
                 cat_slug: str, status: str) -> int:
        r = requests.post(f"{self.base}/posts", auth=self.auth, timeout=TIMEOUT, json={
            "title": titulo,
            "content": conteudo,
            "excerpt": excerpt,
            "status": status,
            "categories": [self.categoria_id(cat_slug)],
        })
        r.raise_for_status()
        return r.json()["id"]


def processar_feed(feed_cfg: dict, vistos: set, wp: WordPress | None,
                   status: str) -> int:
    # Baixa com requests (timeout!) e parseia os bytes: feedparser.parse(url)
    # não tem timeout e trava a rodada se um feed pendurar.
    resp = requests.get(feed_cfg["url"], timeout=TIMEOUT,
                        headers={"User-Agent": "zeroday-feeder/1.0 (+rss aggregator)"})
    resp.raise_for_status()
    parsed = feedparser.parse(resp.content)
    if parsed.bozo and not parsed.entries:
        print(f"  ! {feed_cfg['name']}: feed ilegível ({parsed.bozo_exception})")
        return 0

    novos = 0
    for entry in parsed.entries:
        if novos >= MAX_POR_FEED:
            break

        guid = entry.get("id") or entry.get("link")
        if not guid or guid in vistos:
            continue

        titulo = limpar_texto(entry.get("title", ""))
        link = entry.get("link", "")
        if not titulo or not link:
            continue

        resumo = limpar_texto(entry.get("summary", ""))[:RESUMO_MAX]
        if resumo and len(resumo) == RESUMO_MAX:
            resumo = resumo.rsplit(" ", 1)[0] + "…"

        cat = classificar(titulo, resumo, feed_cfg["categoria"])

        conteudo = (
            f"<p><em>Via {html.escape(feed_cfg['name'])}</em></p>"
            f"<p>{html.escape(resumo)}</p>"
            f'<p><a href="{html.escape(link)}" target="_blank" rel="noopener">'
            f"Ler na fonte &rarr;</a></p>"
        )

        if wp is None:
            print(f"  [dry-run] [{cat}] {titulo}")
        else:
            post_id = wp.publicar(titulo, conteudo, resumo, cat, status)
            print(f"  + [{cat}] #{post_id} {titulo}")
            vistos.add(guid)
        novos += 1

    return novos


def main() -> None:
    parser = argparse.ArgumentParser(description="zeroday feeder")
    parser.add_argument("--dry-run", action="store_true", help="não publica, só lista")
    parser.add_argument("--draft", action="store_true", help="publica como rascunho")
    args = parser.parse_args()

    vistos = carregar_state()
    wp = None
    if not args.dry_run:
        wp = WordPress(carregar_env())
    status = "draft" if args.draft else "publish"

    total = 0
    for feed_cfg in FEEDS:
        print(f"==> {feed_cfg['name']}")
        try:
            total += processar_feed(feed_cfg, vistos, wp, status)
        except Exception as exc:  # um feed quebrado não derruba a rodada
            print(f"  ! erro: {exc}")

    if wp is not None:
        salvar_state(vistos)
    print(f"\n{total} novo(s).")


if __name__ == "__main__":
    main()
