<?php

declare(strict_types=1);

namespace APS\Common\Tests;

use APS\Common\Text;
use PHPUnit\Framework\TestCase;

/** The one text rule per language — the corpus is folded identically by the JS half. */
class TextTest extends TestCase {
	/** @dataProvider corpus */
	public function testFoldMatchesTheCorpus(string $input, string $folded): void {
		self::assertSame($folded, Text::fold($input));
	}

	/** @dataProvider corpus */
	public function testSlugMatchesTheCorpus(string $input, string $_, ?string $slug): void {
		if ($slug !== null) {
			self::assertSame($slug, Text::slugFor($input));
		}
	}

	public function testSlugCapsAtSixtyFourAndTrimsSeparators(): void {
		self::assertSame(str_repeat('a', 64), Text::slugFor(str_repeat('a', 70)));
		self::assertSame('casa_de_la_cultura', Text::slugFor(' Casa de la cultura '));
	}

	/** @return list<array{string, string, ?string}> */
	public static function corpus(): array {
		$entries = json_decode(
			(string)file_get_contents(__DIR__ . '/../js/fold-corpus.json'),
			true,
		);
		$cases = [];
		foreach ($entries as $entry) {
			$cases[$entry['input']] = [$entry['input'], $entry['folded'], $entry['slug'] ?? null];
		}

		return $cases;
	}
}
