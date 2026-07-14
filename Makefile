# KaGeo (koleksi-mg) — shortcut Docker Compose.
# Semua perintah otomatis pakai --env-file .env.docker (lihat docs/deploy-docker.md).
#
# Contoh:  make build && make up
#          make artisan cmd="migrate:status"
#          make logs s=queue

ENV_FILE ?= .env.docker
DC       := docker compose --env-file $(ENV_FILE)

# Argumen bebas
cmd ?=
s   ?=

.DEFAULT_GOAL := help

.PHONY: help
help: ## Tampilkan daftar perintah
	@grep -E '^[a-zA-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN{FS=":.*?## "}{printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

# ------------------------------------------------------------------ lifecycle
.PHONY: build
build: ## Build image app + web
	$(DC) build

.PHONY: up
up: ## Jalankan semua service (detached)
	$(DC) up -d

.PHONY: down
down: ## Stop & hapus container (volume TETAP aman)
	$(DC) down

.PHONY: restart
restart: ## Restart service app & web (mis. setelah ubah .env.docker)
	$(DC) restart app web

.PHONY: ps
ps: ## Status service
	$(DC) ps

.PHONY: deploy
deploy: ## Deploy versi baru: build + recreate (jalankan setelah git pull)
	$(DC) build
	$(DC) up -d
	@echo ">> deploy selesai. cek: make logs s=app"

# ------------------------------------------------------------------ setup
.PHONY: key
key: ## Generate APP_KEY (tempel hasilnya ke APP_KEY= di .env.docker)
	$(DC) run --rm app php artisan key:generate --show

# ------------------------------------------------------------------ logs / shell
.PHONY: logs
logs: ## Log service (semua, atau `make logs s=queue`)
	$(DC) logs -f $(s)

.PHONY: shell
shell: ## Masuk shell container app
	$(DC) exec app bash

.PHONY: tinker
tinker: ## Buka tinker
	$(DC) exec app php artisan tinker

.PHONY: artisan
artisan: ## Jalankan artisan: `make artisan cmd="route:list"`
	$(DC) exec app php artisan $(cmd)

# ------------------------------------------------------------------ database
.PHONY: migrate
migrate: ## Jalankan migrasi
	$(DC) exec app php artisan migrate --force

.PHONY: seed
seed: ## Jalankan seeder (DatabaseSeeder + MasterDataDummySeeder)
	$(DC) exec app php artisan db:seed --force
	$(DC) exec app php artisan db:seed --class=MasterDataDummySeeder --force

.PHONY: backup-db
backup-db: ## Dump database ke backup-YYYY-MM-DD.sql.gz
	$(DC) exec -T postgres pg_dump -U $${DB_USERNAME:-kageo} $${DB_DATABASE:-kageo} | gzip > backup-$$(date +%F).sql.gz
	@echo ">> tersimpan: backup-$$(date +%F).sql.gz"

# ------------------------------------------------------------------ danger
.PHONY: fresh
fresh: ## RESET TOTAL: hapus semua volume (DB/redis/upload) lalu build + up
	@printf "⚠️  Ini MENGHAPUS SEMUA DATA (DB, upload). Ketik 'yes' untuk lanjut: " && read ans && [ "$$ans" = "yes" ]
	$(DC) down -v
	$(DC) build
	$(DC) up -d
	@echo ">> fresh selesai. cek: make logs s=app"
