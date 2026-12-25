<?php

// SPDX-FileCopyrightText: 2026 APS Conecta
// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace APS\Common\Tests;

use APS\Common\StartupScreen;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

/** The startup screen's HTML, read as a browser reads it: parsed, never matched as a string of tags. */
class StartupScreenTest extends TestCase {
	public function testShowsCoresSpinnerWithOneStatusForScreenReaders(): void {
		$page = self::page('Farmacia');

		$status = $page->query('//*[@role="status"]');
		self::assertSame(1, $status->length);
		self::assertSame('icon-loading', $status->item(0)->getAttribute('class'));
		self::assertSame('Cargando…', trim($status->item(0)->textContent));
		self::assertSame(1, $page->query('//*[@role="status"]/*[@class="hidden-visually"]')->length);
	}

	/** @dataProvider names */
	public function testTheFailureLineNamesTheAppEscaped(string $name): void {
		$page = self::page($name);

		$line = $page->query('//p');
		self::assertSame(1, $line->length);
		self::assertSame(
			"«{$name}» no se pudo cargar. Recarga la página y, si sigue igual, avisa al administrador.",
			trim($line->item(0)->textContent),
		);
		self::assertSame(0, $page->query('//p/*')->length);
	}

	/** @return list<array{string}> */
	public static function names(): array {
		return [['Farmacia'], ['Estadística'], ['<b>A</b> & "B" \'C\''], ['</p><script>x()</script>']];
	}

	/** The browser is what proves the 20 s; this holds the CSS that makes it so. */
	public function testTheFailureLineIsHiddenUnderTheSpinnerAndRevealedAfterTwentySecondsByCssAlone(): void {
		$page = self::page('Farmacia');

		$css = $page->query('//style')->item(0)->textContent;
		self::assertSame(1, preg_match('/ p \{[^}]*visibility: hidden;[^}]*animation: (\S+) 0s 20s forwards;/', $css, $reveal));
		self::assertMatchesRegularExpression('/\.icon-loading \{ grid-row: 2; \}.* p \{ grid-row: 3;/s', $css);
		self::assertMatchesRegularExpression('/@keyframes ' . preg_quote($reveal[1], '/') . ' \{\s*to \{ visibility: visible; \}/', $css);
		self::assertSame(0, $page->query('//script|//noscript|//@onload|//@onerror')->length);
	}

	private static function page(string $name): DOMXPath {
		$document = new DOMDocument();
		self::assertTrue($document->loadHTML(
			'<!DOCTYPE html><meta charset="utf-8"><div id="app">' . StartupScreen::html($name) . '</div>',
			LIBXML_NOERROR,
		));

		return new DOMXPath($document);
	}
}
