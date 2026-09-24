# The shared package's own suite — the apps' bare-container shape, no Nextcloud.
IMG := aps-common-test
DOCKER := docker run --rm -v "$(CURDIR)":/app -w /app $(IMG)

.PHONY: test test-image clean

test-image:
	docker build -q -f Dockerfile.test -t $(IMG) . >/dev/null

test: test-image
	$(DOCKER) sh -c "composer install --no-interaction --no-progress -q && vendor/bin/phpunit --testdox"

clean:
	rm -rf vendor .phpunit.cache
