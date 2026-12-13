<?php

/**
 * This file contains tests for CONTENIDO cRequestValidator.
 *
 * @package    Testing
 * @subpackage Test_RequestValidator
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

/**
 * Class to test cRequestValidator.
 *
 * @package    Testing
 * @subpackage Test_RequestValidator
 */
class cRequestValidatorTest extends cTestingTestCase
{
    public function testCheckValueByRegexpAllInteger()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['-42', '-1', '000', '0', '1', '42', '001', -42, -1, 0, 1, 42];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_ALL_INTEGER));
        }
    }

    public function testCheckValueByRegexpInteger()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['000', '0', '1', '42', '001', 0, 1, 42];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_INTEGER));
        }

        $invalidValues = ['-42', '-1', '1.5', 1.5, -42, -1, 'abc', null, false, true];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_INTEGER));
        }
    }

    public function testCheckValueByRegexpPositiveInteger()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['1', '42', '001'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_POSITIVE_INTEGER));
        }

        $invalidValues = ['0', '000', '', '-1', '1.5', 'abc', null, false, true];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_POSITIVE_INTEGER));
        }
    }

    public function testCheckValueByRegexpPrimitiveString()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['simple text', 'Alpha-123_test'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_PRIMITIVESTRING));
        }

        $invalidValues = ['text`', 'über'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_PRIMITIVESTRING));
        }
    }

    public function testCheckValueByRegexpString()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['simple text', 'Alpha-123_test'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_STRING));
        }

        $invalidValues = ['text`', 'über'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_STRING));
        }
    }

    public function testCheckValueByRegexpHash32()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['0123456789abcdef0123456789ABCDEF'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_HASH32));
        }

        $invalidValues = ['0123456789abcdef0123456789ABCDE', '0123456789abcdef0123456789ABCDEFG', '0123456789abcdef0123456789ABCDE!'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_HASH32));
        }
    }

    public function testCheckValueByRegexpBelang()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['en_US', 'de_DE'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_BELANG));
        }

        $invalidValues = ['en_us', 'EN_US', 'eng_US', 'en-USA'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_BELANG));
        }
    }

    public function testCheckValueByRegexpAreaString()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['area', 'my_area', ''];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_AREASTRING));
        }

        $invalidValues = ['area1', 'my-area'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_AREASTRING));
        }
    }

    public function testCheckValueByRegexpPathString()
    {
        $validator = cRequestValidator::getInstance();

        $validValues = ['', 'folder/', 'dbfs:', 'dbfs:/*'];
        foreach ($validValues as $value) {
            $this->assertTrue($validator->checkValueByRegexp($value, cRequestValidator::CHECK_PATHSTRING));
        }

        $invalidValues = ['folder', 'filename.txt'];
        foreach ($invalidValues as $value) {
            $this->assertFalse($validator->checkValueByRegexp($value, cRequestValidator::CHECK_PATHSTRING));
        }
    }
}
