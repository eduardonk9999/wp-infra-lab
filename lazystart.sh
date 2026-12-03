#!/usr/bin/env bash
# zeroday — sobe o ambiente, instala o WordPress e popula conteúdo de exemplo.
# Idempotente: se o WP já está instalado, só sobe os containers.
set -euo pipefail
cd "$(dirname "$0")"

source .env

wp() {
	docker compose run --rm -e HOME=/tmp wpcli wp "$@"
}

echo "==> Subindo containers..."
docker compose up -d web database

echo "==> Aguardando o core do WordPress (wp-config.php)..."
for i in $(seq 1 60); do
	[ -f www/wp-config.php ] && break
	sleep 2
done
if [ ! -f www/wp-config.php ]; then
	echo "ERRO: wp-config.php não apareceu. Veja: docker compose logs web" >&2
	exit 1
fi

if wp core is-installed >/dev/null 2>&1; then
	echo "==> WordPress já instalado. Nada a fazer."
	echo "    Site: http://localhost:${WEB_PORT}"
	exit 0
fi

echo "==> Instalando WordPress..."
wp core install \
	--url="http://localhost:${WEB_PORT}" \
	--title="zeroday" \
	--admin_user="admin" \
	--admin_password="$WP_ADMIN_PASSWORD" \
	--admin_email="admin@zeroday.local" \
	--skip-email

wp option update blogdescription "Notícias de hacking, invasões, CTF e bug bounty"
wp option update timezone_string "America/Sao_Paulo"
wp language core install pt_BR --activate
wp theme activate zeroday
wp rewrite structure '/%category%/%postname%/' --hard

echo "==> Limpando conteúdo padrão..."
wp post delete 1 2 --force >/dev/null 2>&1 || true

echo "==> Criando categorias..."
CAT_INVASOES=$(wp term create category "Invasões" --slug=invasoes --porcelain)
CAT_CTF=$(wp term create category "CTF" --slug=ctf --porcelain)
CAT_BB=$(wp term create category "Bug Bounty" --slug=bug-bounty --porcelain)
CAT_VULNS=$(wp term create category "Vulnerabilidades" --slug=vulnerabilidades --porcelain)

# Remove a "Uncategorized" (troca a categoria padrão antes, senão o WP não deixa).
wp option update default_category "$CAT_INVASOES" >/dev/null
wp term delete category 1 >/dev/null 2>&1 || true

criar_post() {
	local titulo="$1" cat_id="$2" data="$3" excerpt="$4" conteudo="$5"
	wp post create \
		--post_title="$titulo" \
		--post_status=publish \
		--post_author=1 \
		--post_category="$cat_id" \
		--post_date="$data" \
		--post_excerpt="$excerpt" \
		--post_content="$conteudo" \
		--porcelain >/dev/null
	echo "    + $titulo"
}

echo "==> Criando posts de exemplo (conteúdo fictício)..."

NOTA="<p><em>Conteúdo fictício de exemplo, gerado para desenvolvimento do tema.</em></p>"

criar_post "Relatório anual aponta crescimento de incidentes de ransomware no varejo" "$CAT_INVASOES" "2026-11-20 09:00:00" \
	"Levantamento fictício resume tendências de incidentes no setor e reforça a importância de MFA e backups testados." \
	"$NOTA<p>Um relatório fictício do setor aponta crescimento de incidentes de ransomware no varejo em 2026. As recomendações dos autores são as de sempre: MFA em acessos remotos, segmentação de rede, backups testados e plano de resposta a incidentes ensaiado.</p>"

criar_post "Empresa fictícia publica post-mortem transparente após invasão" "$CAT_INVASOES" "2026-11-24 10:30:00" \
	"Post-mortem público vira referência de comunicação de crise: linha do tempo clara, causa raiz e ações de correção." \
	"$NOTA<p>A empresa fictícia Acme publicou um post-mortem detalhado sobre a invasão que sofreu, com linha do tempo, causa raiz e ações de correção. A transparência foi elogiada pela comunidade de segurança e virou estudo de caso de comunicação de crise.</p>"

criar_post "Golpes de phishing com QR code seguem em alta, alertam equipes de resposta" "$CAT_INVASOES" "2026-11-27 14:00:00" \
	"Campanhas de quishing continuam crescendo; a defesa passa por conscientização e verificação de remetentes." \
	"$NOTA<p>Equipes de resposta a incidentes seguem alertando para golpes de phishing baseados em QR code. A recomendação para usuários é desconfiar de códigos recebidos por e-mail e sempre conferir o endereço antes de digitar credenciais.</p>"

criar_post "Equipe brasileira se classifica para final de CTF internacional" "$CAT_CTF" "2026-11-22 11:00:00" \
	"Time universitário garante vaga na final após maratona de 48 horas de desafios de web, pwn, crypto e forense." \
	"$NOTA<p>Uma equipe universitária brasileira (fictícia) se classificou para a final de um CTF internacional depois de 48 horas de competição. A final acontece em março, no formato ataque e defesa.</p>"

criar_post "Plataforma de treino lança temporada nova de desafios web" "$CAT_CTF" "2026-11-25 16:00:00" \
	"Temporada traz trilha progressiva de desafios web, do básico ao avançado, com ranking mensal e certificado." \
	"$NOTA<p>Uma plataforma fictícia de treino lançou sua nova temporada de desafios web, com trilha progressiva e ranking mensal. Boa pedida para quem está montando rotina de estudo de segurança ofensiva.</p>"

criar_post "Como montar um time de CTF: papéis, rotina e divisão de categorias" "$CAT_CTF" "2026-11-28 09:30:00" \
	"Guia rápido sobre formação de times: especialização por categoria, writeups internos e treinos regulares." \
	"$NOTA<p>Times consistentes de CTF costumam dividir especialidades (web, pwn, crypto, forense, misc), manter writeups internos dos desafios resolvidos e treinar em horários fixos. O artigo resume como começar um time do zero.</p>"

criar_post "Programa de bug bounty fictício anuncia pagamento recorde do ano" "$CAT_BB" "2026-11-21 13:00:00" \
	"Recompensa recorde foi paga por uma cadeia de falhas crítica reportada de forma responsável." \
	"$NOTA<p>Um programa fictício de bug bounty anunciou o maior pagamento do ano, concedido a um pesquisador que reportou uma cadeia de falhas crítica de forma responsável. O caso reforça o valor da divulgação coordenada.</p>"

criar_post "Primeiro relatório de bug bounty: o que separa um reporte aceito de um duplicado" "$CAT_BB" "2026-11-26 10:00:00" \
	"Escopo bem lido, impacto demonstrado e passos de reprodução claros: o básico que aumenta a taxa de aceite." \
	"$NOTA<p>Para quem está começando em bug bounty, a diferença entre um reporte aceito e um duplicado costuma estar no básico: ler o escopo com atenção, demonstrar impacto real e escrever passos de reprodução claros e completos.</p>"

criar_post "Plataformas de bounty publicam estatísticas de 2026" "$CAT_BB" "2026-11-29 15:30:00" \
	"Números fictícios do ano: mais programas públicos, tempo de triagem menor e foco crescente em APIs." \
	"$NOTA<p>As estatísticas (fictícias) de 2026 mostram mais programas públicos, triagem mais rápida e foco crescente em APIs. Para caçadores, a leitura é clara: especialização em testes de API segue valendo o investimento.</p>"

criar_post "Patch Tuesday corrige lote de falhas críticas; atualize os servidores" "$CAT_VULNS" "2026-11-23 08:00:00" \
	"Rodada mensal de correções inclui falhas críticas já exploradas; a orientação é priorizar a atualização." \
	"$NOTA<p>A rodada mensal fictícia de correções trouxe um lote de falhas críticas, algumas já exploradas ativamente. A orientação para administradores é priorizar a atualização dos sistemas expostos à internet.</p>"

criar_post "Biblioteca open source popular recebe correção para falha de severidade alta" "$CAT_VULNS" "2026-11-27 17:00:00" \
	"Mantenedores publicaram versão corrigida e orientam atualização imediata; não há registro de exploração." \
	"$NOTA<p>Os mantenedores de uma biblioteca open source popular (fictícia) publicaram correção para uma falha de severidade alta. Não há registro de exploração ativa, mas a orientação é atualizar o quanto antes.</p>"

criar_post "CISA fictícia adiciona novas entradas ao catálogo de vulnerabilidades exploradas" "$CAT_VULNS" "2026-12-01 09:00:00" \
	"Catálogo de vulnerabilidades conhecidas e exploradas ganha novas entradas; órgãos têm prazo para corrigir." \
	"$NOTA<p>O catálogo fictício de vulnerabilidades conhecidas e exploradas ganhou novas entradas nesta semana. Para times de segurança, o catálogo segue sendo um bom guia de priorização de patches.</p>"

echo
echo "==> Pronto!"
echo "    Site:  http://localhost:${WEB_PORT}"
echo "    Admin: http://localhost:${WEB_PORT}/wp-admin (usuário admin, senha no .env)"