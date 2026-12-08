# The shared package's own suite — the apps' bare-container shape, no Nextcloud.
IMG := aps-common-test
DOCKER := docker run --rm -v "$(CURDIR)":/app -w /app $(IMG)

.PHONY: test style format deps test-image clean

test-image:
	docker build -q -f Dockerfile.test -t $(IMG) . >/dev/null

# Vendor lands through the container, so no host PHP is needed.
deps: test-image
	$(DOCKER) composer install --no-interaction --no-progress -q

test: style
	$(DOCKER) vendor/bin/phpunit --testdox

# One code style per language (rule 13): JS with Nextcloud's ESLint config (eslint.config.mjs, on the host: npm ci
# first), PHP with Nextcloud's coding standard through php-cs-fixer (.php-cs-fixer.dist.php) and shell with
# shellcheck, the last two in the test image. Every check runs before the target fails, so one run names every line
# to change.
STYLE := status=0; \
	vendor/bin/php-cs-fixer check --diff || status=1; \
	shellcheck .githooks/pre-commit || status=1; \
	exit $$status

style: deps
	npm run lint-js; status=$$?; \
	$(DOCKER) sh -c '$(STYLE)' || status=1; \
	exit $$status

# shellcheck fixes nothing: what it finds is changed by hand.
format: deps
	-npm run lint-js -- --fix
	$(DOCKER) vendor/bin/php-cs-fixer fix

clean:
	rm -rf vendor .phpunit.cache
