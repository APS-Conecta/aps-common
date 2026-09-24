<?php

declare(strict_types=1);

namespace APS\Common\Tests;

use APS\Common\Refusal;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** The marker half of Refuses.php — the trait half is OCP-bound and ships
 *  for the apps' autoloaders (see that file's docblock). */
final class RefusalTest extends TestCase {
	public function testAnExceptionCanMarkItselfARefusal(): void {
		$refusal = new class ('no') extends RuntimeException implements Refusal {};

		self::assertInstanceOf(Refusal::class, $refusal);
		self::assertSame('no', $refusal->getMessage());
	}
}
