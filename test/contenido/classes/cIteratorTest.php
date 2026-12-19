<?php

/**
 * This file contains tests for the cIterator class.
 *
 * @package    Testing
 * @subpackage Util
 * @license    https://www.contenido.org/license/LIZENZ.txt
 */

class cIteratorTest extends cTestingTestCase
{
    public function testEmptyIteratorReturnsFalse(): void
    {
        $iterator = new cIterator();

        $this->assertSame(0, $iterator->count());
        $this->assertFalse($iterator->next());
    }

    public function testNextReturnsValuesInArrayOrderForNumericAndStringKeys(): void
    {
        $iterator = new cIterator([
            'first' => 'alpha',
            7 => 'beta',
            'last' => 'gamma',
        ]);

        $this->assertSame(3, $iterator->count());
        $this->assertSame('alpha', $iterator->next());
        $this->assertSame('beta', $iterator->next());
        $this->assertSame('gamma', $iterator->next());
        $this->assertFalse($iterator->next());
    }

    public function testResetStartsIterationAgain(): void
    {
        $iterator = new cIterator(['first', 'second']);
        $this->assertSame('first', $iterator->next());

        $iterator->reset();

        $this->assertSame('first', $iterator->next());
        $this->assertSame('second', $iterator->next());
        $this->assertFalse($iterator->next());
    }
}
