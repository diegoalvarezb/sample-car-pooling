# Makefile for car-pooling-challenge
# vim: set ft=make ts=8 noet
# Copyright Cabify.com
# Licence MIT



# Variables
UNAME := $(shell uname -s)
IMAGE := car-pooling-challenge
CONTAINER := car-pooling-dev
PORT := 9091

.EXPORT_ALL_VARIABLES:

.PHONY: help debug ssh dev logs stop build run clean test



# this is godly
# https://news.ycombinator.com/item?id=11939200
help:	### Show this help screen
ifeq ($(UNAME), Linux)
	@grep -P '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'
else
	@# this is not tested, but prepared in advance for you, Mac drivers
	@awk -F ':.*###' '$$0 ~ FS {printf "%15s%s\n", $$1 ":", $$2}' \
		$(MAKEFILE_LIST) | grep -v '@awk' | sort
endif



# Utils
debug:	### Debug Makefile
	@echo $(UNAME)

ssh:	### SSH into the development container
	@docker exec -it $(CONTAINER) bash



# Development
dev:	### Start development server with live-reload
	@echo "🚀 Starting development server..."
	@docker stop $(CONTAINER) 2>/dev/null || true
	@docker rm $(CONTAINER) 2>/dev/null || true
	@docker volume create $(CONTAINER)-vendor 2>/dev/null || true
	@docker build --target dev -t $(IMAGE):dev .
	@docker run -d \
		--name $(CONTAINER) \
		-p $(PORT):9091 \
		-v $$(pwd)/src:/var/www/html \
		-v $(CONTAINER)-vendor:/var/www/html/vendor \
		$(IMAGE):dev
	@echo "✅ Dev server running at http://localhost:$(PORT)"

logs:	### Show development server logs
	@docker logs -f $(CONTAINER)

stop:	### Stop development server
	@docker stop $(CONTAINER) 2>/dev/null || true
	@docker rm $(CONTAINER) 2>/dev/null || true
	@echo "🛑 Server stopped"

test:	### Run test suite
	@echo "🧪 Running tests..."
	@if docker ps -a --format '{{.Names}}' | grep -q "^$(CONTAINER)$$"; then \
		docker exec $(CONTAINER) php artisan test; \
	else \
		echo "⚠️  Container not running. Building test container..."; \
		docker build --target dev -t $(IMAGE):dev .; \
		docker run --rm \
			-v $$(pwd)/src:/var/www/html \
			$(IMAGE):dev php artisan test; \
	fi



# Production
build:	### Build production image
	@echo "🏗  Building production image..."
	@docker build --target prod -t $(IMAGE):latest .

run: build	### Run production container
	@docker stop $(CONTAINER) 2>/dev/null || true
	@docker rm $(CONTAINER) 2>/dev/null || true
	@docker run -d \
		--name $(CONTAINER) \
		-p $(PORT):9091 \
		$(IMAGE):latest
	@echo "✅ Production server running at http://localhost:$(PORT)"



# Cleanup
clean:	### Remove all containers and volumes
	@docker stop $(CONTAINER) 2>/dev/null || true
	@docker rm $(CONTAINER) 2>/dev/null || true
	@docker volume rm $(CONTAINER)-vendor 2>/dev/null || true
	@echo "🧹 Cleaned up"
