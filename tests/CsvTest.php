<?php

declare(strict_types=1);

namespace APS\Common\Tests;

use APS\Common\Csv;
use PHPUnit\Framework\TestCase;

/**
 * The shared CSV core — the same cases both apps' readers pinned separately,
 * stated once where the code lives.
 */
class CsvTest extends TestCase {
	public function testUtf8KeepsValidUtf8Untouched(): void {
		self::assertSame('Ñuñoa', Csv::utf8('Ñuñoa'));
	}

	public function testUtf8ReadsWindows1252AsExcelWritesIt(): void {
		// «Ñuñoa» saved without UTF-8: the bytes are Windows-1252.
		self::assertSame('Ñuñoa', Csv::utf8("\xd1u\xf1oa"));
	}

	public function testDelimiterPrefersSemicolonWhenTheHeaderDoes(): void {
		self::assertSame(';', Csv::delimiterOf("Nombre;Categoría\nA;B\n"));
		self::assertSame(',', Csv::delimiterOf("Nombre,Categoría\nA,B\n"));
	}

	public function testRowsKeepQuotedLineBreaksTogether(): void {
		$rows = Csv::rows("Nombre;Notas\nA;\"línea 1\nlínea 2\"\n");
		self::assertSame([['Nombre', 'Notas'], ['A', "línea 1\nlínea 2"]], $rows);
	}

	public function testRowsKeepBlankLinesForTheCallerToDrop(): void {
		// PHP 8.x fgetcsv answers a blank line with [null] — both apps pin
		// blank lines surviving to the row stream (farmacia CsvReaderTest:126,
		// territorio CsvReaderTest:258-261) so the line numbering holds.
		self::assertSame([['Nombre'], [null]], Csv::rows("Nombre\n\n"));
	}

	public function testTextDefusesEveryFormulaTrigger(): void {
		foreach (['=cmd()', '+56 9', '-1', '@x', "\tpad", "\rnl"] as $cell) {
			self::assertSame("'" . $cell, Csv::text($cell));
		}
	}

	public function testTextLeavesPlainCellsAndBackslashesAlone(): void {
		self::assertSame('56 9 1234', Csv::text('56 9 1234'));
		self::assertSame('c:\\ruta', Csv::text('c:\\ruta'));
		self::assertSame('', Csv::text(''));
	}

	public function testBomIsTheUtf8Marker(): void {
		self::assertSame("\u{FEFF}", Csv::BOM);
	}
}
