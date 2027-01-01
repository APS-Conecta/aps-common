<?php

// SPDX-FileCopyrightText: 2026 APS Conecta
// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace APS\Common\Tests;

use APS\Common\InvalidXlsxException;
use APS\Common\Refusal;
use APS\Common\XlsxReader;
use APS\Common\XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class XlsxTest extends TestCase {
	private const MEGABYTES_20 = 20 * 1024 * 1024;
	private const NOT_A_WORKBOOK = 'El archivo no es una planilla Excel (.xlsx).';

	private string $path;

	protected function setUp(): void {
		$this->path = tempnam(sys_get_temp_dir(), 'xlsx');
	}

	protected function tearDown(): void {
		unlink($this->path);
	}

	public function testAWrittenWorkbookReadsBackTheSame(): void {
		$rows = [
			['Código', 'Concentración', 'Observaciones'],
			['007', '1:1.000', 'Ñandú, «pingüino»'],
			['0', ' con espacios ', "línea 1\nlínea 2\r\nlínea 3\tfin"],
			['=1+1', '<a href="x">&amp;</a>', "'comilla"],
		];
		XlsxWriter::write($this->path, $rows);

		self::assertSame($rows, XlsxReader::rows($this->path));
	}

	public function testANumberIsWrittenAsANumberAndAStringAsText(): void {
		XlsxWriter::write($this->path, [[1004, 12.5, '007', '=1+1']]);

		self::assertSame([[
			['text' => '1004', 'type' => 'number'],
			['text' => '12.5', 'type' => 'number'],
			['text' => '007', 'type' => 'text'],
			['text' => '=1+1', 'type' => 'text'],
		]], XlsxReader::typedRows($this->path));
	}

	/** @return iterable<string, array{int|float, string}> */
	public static function numbers(): iterable {
		yield 'zero' => [0, '0'];
		yield 'a negative integer' => [-3, '-3'];
		yield 'the largest integer' => [PHP_INT_MAX, '9223372036854775807'];
		yield 'a whole float' => [1004.0, '1004'];
		yield 'a negative float' => [-0.5, '-0.5'];
		yield 'a float with all its digits' => [0.1 + 0.2, '0.30000000000000004'];
		yield 'a float PHP prints with an exponent' => [1.5e-7, '0.00000015'];
		yield 'a large float PHP prints with an exponent' => [1e20, '100000000000000000000'];
		yield 'the last of 53 decimals' => [1e-53, '0.' . str_repeat('0', 52) . '1'];
		yield 'past 53 decimals, rounded' => [1e-54, '0.' . str_repeat('0', 53)];
	}

	/** @dataProvider numbers */
	public function testANumberKeepsItsDigitsWithoutAnExponent(int|float $number, string $text): void {
		XlsxWriter::write($this->path, [[$number]]);

		self::assertSame([[['text' => $text, 'type' => 'number']]], XlsxReader::typedRows($this->path));
	}

	/** @return iterable<string, array{float}> */
	public static function notNumbers(): iterable {
		yield 'NaN' => [NAN];
		yield 'infinity' => [INF];
		yield 'minus infinity' => [-INF];
	}

	/** @dataProvider notNumbers */
	public function testNanAndInfinityAreRefusedAndNothingIsWritten(float $value): void {
		file_put_contents($this->path, 'before');
		try {
			XlsxWriter::write($this->path, [['a'], [$value]]);
			self::fail('The file was written');
		} catch (\InvalidArgumentException $e) {
			self::assertSame('A cell cannot hold NaN or an infinity.', $e->getMessage());
		}
		self::assertStringEqualsFile($this->path, 'before');
	}

	/** Rows of strings and nulls, as farmacia passes them, whatever the strings look like. */
	public function testRowsOfStringsGiveTheSameSheetXml(): void {
		XlsxWriter::write($this->path, [['Código', null, ''], ['007', '12.5', '2026-12-31', '=1+1']]);

		$zip = new ZipArchive();
		$zip->open($this->path);
		$sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
		$zip->close();
		self::assertSame('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
			. '<row r="1"><c r="A1" t="inlineStr"><is><t xml:space="preserve">Código</t></is></c></row>'
			. '<row r="2"><c r="A2" t="inlineStr"><is><t xml:space="preserve">007</t></is></c>'
			. '<c r="B2" t="inlineStr"><is><t xml:space="preserve">12.5</t></is></c>'
			. '<c r="C2" t="inlineStr"><is><t xml:space="preserve">2026-12-31</t></is></c>'
			. '<c r="D2" t="inlineStr"><is><t xml:space="preserve">=1+1</t></is></c></row>'
			. '</sheetData></worksheet>', $sheet);
	}

	public function testABlankCellKeepsItsPosition(): void {
		XlsxWriter::write($this->path, [['a', null, '', 'd', null], [], [null, 'b']]);

		// As Csv::rows gives them: '' for a blank cell, [null] for a blank line.
		self::assertSame([['a', '', '', 'd'], [null], ['', 'b']], XlsxReader::rows($this->path));
	}

	public function testColumnsPastZKeepTheirPosition(): void {
		$row = array_map(strval(...), range(1, 30));
		XlsxWriter::write($this->path, [$row]);

		self::assertSame([$row], XlsxReader::rows($this->path));
	}

	public function testACharacterXmlCannotHoldIsReplaced(): void {
		XlsxWriter::write($this->path, [["a\x0Bb"]]);

		self::assertSame([["a\u{FFFD}b"]], XlsxReader::rows($this->path));
	}

	/** What Excel writes and XlsxWriter does not: shared strings, numbers, booleans, errors, bare rows. */
	public function testReadsTheFirstSheetAsExcelSavesIt(): void {
		$this->workbook(
			'<row r="2"><c r="A2" t="s"><v>0</v></c><c r="B2"><v>7.5</v></c><c r="C2" t="b"><v>1</v></c>'
			. '<c r="D2" t="e"><v>#N/A</v></c><c r="E2" s="1"/><c r="F2" t="s"><v>1</v></c></row><row r="9"/>',
			['xl/sharedStrings.xml' => '<sst><si><r><t>Para</t></r><r><t>cetamol</t></r><rPh sb="0" eb="1"><t>x</t></rPh></si><si><t>500</t></si></sst>'],
		);

		self::assertSame([[null], ['Paracetamol', '7.5', '1', '', '', '500']], XlsxReader::rows($this->path));
	}

	/** @return iterable<string, array{string}> */
	public static function brokenSheets(): iterable {
		yield 'cut short' => ['<row r="1"><c r="A1"><v>1</v></c></row><row r="2"><c'];
		yield 'no column letters' => ['<row r="1"><c r="11"><v>1</v></c></row>'];
		yield 'a column Excel does not have' => ['<row r="1"><c r="AAAA1"><v>1</v></c></row>'];
	}

	/** @dataProvider brokenSheets */
	public function testABrokenSheetIsRefused(string $sheetData): void {
		$this->workbook($sheetData);

		$this->assertRefused(self::NOT_A_WORKBOOK);
	}

	/** @return iterable<string, array{array<string, string>}> */
	public static function brokenParts(): iterable {
		yield 'a workbook that is not XML' => [['xl/workbook.xml' => 'no']];
		yield 'an empty workbook' => [['xl/workbook.xml' => '']];
		yield 'a first sheet nothing relates' => [['xl/_rels/workbook.xml.rels' => '<Relationships/>']];
		yield 'no first sheet part' => [['xl/_rels/workbook.xml.rels' => '<Relationships><Relationship Id="rId2" Target="none.xml"/></Relationships>']];
		yield 'an empty first sheet part' => [['xl/worksheets/sheet2.xml' => '']];
		yield 'shared strings cut short' => [['xl/sharedStrings.xml' => '<sst><si><t>a</t></si><si>']];
	}

	/**
	 * @dataProvider brokenParts
	 * @param array<string, string> $parts
	 */
	public function testABrokenPartIsRefused(array $parts): void {
		$this->workbook('', $parts);

		$this->assertRefused(self::NOT_A_WORKBOOK);
	}

	public function testAnEmptyOrMissingSharedStringIsBlank(): void {
		$this->workbook(
			'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>9</v></c><c r="C1" t="s"><v>1</v></c></row>',
			['xl/sharedStrings.xml' => '<sst><si/><si><t>c</t></si></sst>'],
		);

		self::assertSame([['', '', 'c']], XlsxReader::rows($this->path));
	}

	public function testReadsAStrictOoxmlWorkbook(): void {
		$this->workbook('<row r="1"><c r="A1"><v>1</v></c></row>', [
			'xl/workbook.xml' => '<workbook xmlns:r="http://purl.oclc.org/ooxml/officeDocument/relationships">'
				. '<sheets><sheet name="Primera" r:id="rId2"/></sheets></workbook>',
		]);

		self::assertSame([['1']], XlsxReader::rows($this->path));
	}

	/** @return iterable<string, array{string}> */
	public static function unwritablePaths(): iterable {
		yield 'under a regular file, refused on open' => ['/no'];
		yield 'in a directory that does not exist, refused on close' => ['.d/no'];
	}

	/** @dataProvider unwritablePaths */
	public function testAnUnwritablePathThrows(string $suffix): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('The Workbook could not be written.');

		XlsxWriter::write($this->path . $suffix, [['a']]);
	}

	public function testAFileThatIsNotAWorkbookIsRefused(): void {
		file_put_contents($this->path, "Código;Nombre\n007;x\n");

		$this->assertRefused(self::NOT_A_WORKBOOK);
	}

	public function testAZipThatIsNotAWorkbookIsRefused(): void {
		$this->zip(['hola.txt' => 'hola']);

		$this->assertRefused(self::NOT_A_WORKBOOK);
	}

	public function testAWorkbookInflatingTo20MbIsRead(): void {
		$this->inflatingTo(self::MEGABYTES_20);

		self::assertSame([['1']], XlsxReader::rows($this->path));
	}

	public function testAWorkbookInflatingPast20MbIsRefused(): void {
		$this->inflatingTo(self::MEGABYTES_20 + 1);

		$this->assertRefused('La planilla es demasiado grande para leerla (más de 20 MB descomprimida).');
	}

	// The size the guard adds up is only what the zip declares.
	public function testAPartThatDeclaresLessThanItInflatesToIsRefused(): void {
		$sheetData = str_repeat('<!--' . str_repeat(' ', 1017) . '-->', 20 * 1024 + 1) . '<row r="1"><c r="A1"><v>1</v></c></row>';
		$this->workbook($sheetData);
		$real = strlen("<worksheet><sheetData>$sheetData</sheetData></worksheet>");
		file_put_contents($this->path, str_replace(pack('V', $real), pack('V', 100), (string)file_get_contents($this->path)));

		$this->assertRefused(self::NOT_A_WORKBOOK);
	}

	// A few bytes of references must not make millions of blank cells.
	public function testAMillionCellsAreRead(): void {
		$this->workbook('<row r="1000000"><c r="A1000000"><v>1</v></c></row>');

		// Counted first: PHPUnit would export a million rows handed to assertCount.
		$rows = count(XlsxReader::rows($this->path));
		self::assertSame(1_000_000, $rows);
	}

	public function testPastAMillionCellsIsRefused(): void {
		$this->workbook('<row r="1000000"><c r="B1000000"><v>1</v></c></row>');

		$this->assertRefused('La planilla es demasiado grande para leerla (más de un millón de celdas).');
	}

	/** @return iterable<string, array{string, array{text: string, type: string}}> */
	public static function savedCells(): iterable {
		yield 'a number' => ['<c r="A1"><v>7.5</v></c>', ['text' => '7.5', 'type' => 'number']];
		yield 'a number, its type written out' => ['<c r="A1" t="n"><v>7.5</v></c>', ['text' => '7.5', 'type' => 'number']];
		yield 'a number keeps its stored digits' => ['<c r="A1"><v>2.5000000000000001E-2</v></c>', ['text' => '2.5000000000000001E-2', 'type' => 'number']];
		yield 'a date, a number with a style' => ['<c r="A1" s="1"><v>46381</v></c>', ['text' => '46381', 'type' => 'number']];
		yield 'a boolean' => ['<c r="A1" t="b"><v>1</v></c>', ['text' => '1', 'type' => 'boolean']];
		yield 'a formula that gives a boolean' => ['<c r="A1" t="b"><f>1&gt;2</f><v>0</v></c>', ['text' => '0', 'type' => 'boolean']];
		yield 'an error' => ['<c r="A1" t="e"><f>NA()</f><v>#N/A</v></c>', ['text' => '#N/A', 'type' => 'error']];
		yield 'a shared string that looks like a number' => ['<c r="A1" t="s"><v>0</v></c>', ['text' => '500', 'type' => 'text']];
		yield 'an inline string' => ['<c r="A1" t="inlineStr"><is><t>007</t></is></c>', ['text' => '007', 'type' => 'text']];
		yield 'a formula that gives text' => ['<c r="A1" t="str"><f>"a"&amp;"b"</f><v>ab</v></c>', ['text' => 'ab', 'type' => 'text']];
		yield 'a formula that gives empty text' => ['<c r="A1" t="str"><f>""</f><v></v></c>', ['text' => '', 'type' => 'text']];
		yield 'an ISO 8601 date, as Strict OOXML saves it' => ['<c r="A1" t="d"><v>2026-12-25</v></c>', ['text' => '2026-12-25', 'type' => 'text']];
		yield 'a formula nobody calculated' => ['<c r="A1"><f>1+1</f><v></v></c>', ['text' => '', 'type' => 'blank']];
		yield 'a blank cell with a style' => ['<c r="A1" s="1"/>', ['text' => '', 'type' => 'blank']];
		yield 'no cell' => ['', ['text' => '', 'type' => 'blank']];
	}

	/**
	 * @dataProvider savedCells
	 * @param array{text: string, type: string} $expected
	 */
	public function testTypedRowsGiveEachCellsTextAndType(string $cell, array $expected): void {
		$this->workbook('<row r="1">' . $cell . '<c r="B1" t="s"><v>1</v></c></row>', [
			'xl/sharedStrings.xml' => '<sst><si><t>500</t></si><si><t>fin</t></si></sst>',
		]);

		self::assertSame([[$expected, ['text' => 'fin', 'type' => 'text']]], XlsxReader::typedRows($this->path));
	}

	public function testTypedRowsTellTheFiveTypesApartInOneRow(): void {
		$this->workbook('<row r="1"><c r="A1" t="e"><v>#N/A</v></c><c r="B1"><v>7.5</v></c><c r="C1" t="b"><v>1</v></c><c r="D1" s="1"/><c r="E1" t="inlineStr"><is><t>007</t></is></c></row>');

		self::assertSame([[
			['text' => '#N/A', 'type' => 'error'],
			['text' => '7.5', 'type' => 'number'],
			['text' => '1', 'type' => 'boolean'],
			['text' => '', 'type' => 'blank'],
			['text' => '007', 'type' => 'text'],
		]], XlsxReader::typedRows($this->path));
	}

	public function testAnErrorCellKeepsItsPlaceInTypedRowsAlone(): void {
		$this->workbook('<row r="2"><c r="A2"><v>1</v></c><c r="B2" t="e"><v>#REF!</v></c></row><row r="3"><c r="A3" t="e"><v>#N/A</v></c></row>');

		self::assertSame([[null], ['1']], XlsxReader::rows($this->path));
		self::assertSame([
			[['text' => '', 'type' => 'blank']],
			[['text' => '1', 'type' => 'number'], ['text' => '#REF!', 'type' => 'error']],
			[['text' => '#N/A', 'type' => 'error']],
		], XlsxReader::typedRows($this->path));
	}

	public function testTypedRowsHoldTheSizeLimit(): void {
		$this->inflatingTo(self::MEGABYTES_20);
		self::assertSame([[['text' => '1', 'type' => 'number']]], XlsxReader::typedRows($this->path));

		$this->inflatingTo(self::MEGABYTES_20 + 1);
		$this->expectException(InvalidXlsxException::class);
		$this->expectExceptionMessage('más de 20 MB descomprimida');
		XlsxReader::typedRows($this->path);
	}

	public function testTypedRowsHoldTheCellLimit(): void {
		$this->workbook('<row r="1000000"><c r="A1000000"><v>1</v></c></row>');
		$rows = count(XlsxReader::typedRows($this->path));
		self::assertSame(1_000_000, $rows);

		$this->workbook('<row r="1000000"><c r="B1000000"><v>1</v></c></row>');
		$this->expectException(InvalidXlsxException::class);
		$this->expectExceptionMessage('más de un millón de celdas');
		XlsxReader::typedRows($this->path);
	}

	private function assertRefused(string $sentence): void {
		try {
			XlsxReader::rows($this->path);
			self::fail('The file was read');
		} catch (InvalidXlsxException $e) {
			self::assertInstanceOf(Refusal::class, $e);
			self::assertSame($sentence, $e->getMessage());
		}
	}

	/** A Workbook of $bytes inflated, the bulk of them in a part nothing reads. */
	private function inflatingTo(int $bytes): void {
		$this->workbook('<row r="1"><c r="A1"><v>1</v></c></row>');
		$zip = new ZipArchive();
		$zip->open($this->path);
		$used = 0;
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$used += $zip->statIndex($i)['size'];
		}
		$zip->addFromString('xl/media/padding.bin', str_repeat('0', $bytes - $used));
		$zip->close();
	}

	/**
	 * A Workbook whose first sheet, in workbook order, is in its second part.
	 *
	 * @param array<string, string> $parts
	 */
	private function workbook(string $sheetData, array $parts = []): void {
		$this->zip($parts + [
			'xl/workbook.xml' => '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
				. '<sheets><sheet name="Primera" r:id="rId2"/><sheet name="Otra" r:id="rId1"/></sheets></workbook>',
			'xl/_rels/workbook.xml.rels' => '<Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/>'
				. '<Relationship Id="rId2" Target="/xl/worksheets/sheet2.xml"/></Relationships>',
			'xl/worksheets/sheet1.xml' => '<worksheet><sheetData><row r="1"><c r="A1"><v>2</v></c></row></sheetData></worksheet>',
			'xl/worksheets/sheet2.xml' => "<worksheet><sheetData>$sheetData</sheetData></worksheet>",
		]);
	}

	/** @param array<string, string> $parts */
	private function zip(array $parts): void {
		$zip = new ZipArchive();
		$zip->open($this->path, ZipArchive::OVERWRITE);
		foreach ($parts as $name => $content) {
			$zip->addFromString($name, $content);
		}
		$zip->close();
	}
}
