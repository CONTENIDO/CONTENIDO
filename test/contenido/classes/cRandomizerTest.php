<?php

/**
 * This file contains tests for the cRandomizer class.
 *
 * @package    Testing
 * @subpackage Util
 * @license    https://www.contenido.org/license/LIZENZ.txt
 */

class cRandomizerTest extends cTestingTestCase
{
    public function testGetBytesReturnsHexadecimalStringWithRequestedLength(): void
    {
        foreach ([1, 2, 31, 32] as $length) {
            $value = cRandomizer::getBytes($length);

            $this->assertSame($length, strlen($value));
            $this->assertMatchesRegularExpression('/\A[0-9a-f]+\z/', $value);
        }
    }

    public function testGetBytesUsesThirtyTwoCharactersByDefault(): void
    {
        $this->assertSame(32, strlen(cRandomizer::getBytes()));
    }

    public function testGetBytesRejectsNonPositiveLength(): void
    {
        $this->expectException(cInvalidArgumentException::class);

        cRandomizer::getBytes(0);
    }

    public function testGetBytesFromStringReturnsOnlyCharactersFromSet(): void
    {
        $value = cRandomizer::getBytesFromString('abc123', 24);

        $this->assertSame(24, strlen($value));
        $this->assertMatchesRegularExpression('/\A[abc123]+\z/', $value);
    }

    public function testGetBytesFromStringRejectsNonPositiveLength(): void
    {
        $this->expectException(cInvalidArgumentException::class);

        cRandomizer::getBytesFromString('abc', 0);
    }

    public function testGetBytesFromStringRejectsEmptyCharacterSet(): void
    {
        $this->expectException(cInvalidArgumentException::class);

        cRandomizer::getBytesFromString('', 1);
    }

    public function testGetIntReturnsValueWithinRequestedRange(): void
    {
        $value = cRandomizer::getInt(-5, 5);

        $this->assertGreaterThanOrEqual(-5, $value);
        $this->assertLessThanOrEqual(5, $value);
    }

    public function testGetIntReturnsOnlyValueWhenBoundsAreEqual(): void
    {
        $this->assertSame(7, cRandomizer::getInt(7, 7));
    }

    public function testGetIntRejectsInvalidRange(): void
    {
        $this->expectException(cInvalidArgumentException::class);

        cRandomizer::getInt(2, 1);
    }

    public function testNextIntReturnsInteger(): void
    {
        $this->assertIsInt(cRandomizer::nextInt());
    }
}
