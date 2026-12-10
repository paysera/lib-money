<?php

declare(strict_types=1);

namespace Evp\Component\Money\Tests;

use Evp\Component\Money\CurrencyIsoNumber;
use Evp\Component\Money\MoneyException;
use PHPUnit\Framework\TestCase;

class CurrencyIsoNumberTest extends TestCase
{
    /**
     * @param string $currencyNumber
     * @param string $expectedCurrencyNumber
     *
     * @dataProvider getCurrencyCodeProvider
     */
    public function testGetCurrencyCode($currencyNumber, $expectedCurrencyNumber)
    {
        $currencyIsoNumber = new CurrencyIsoNumber();
        $this->assertEquals($expectedCurrencyNumber, $currencyIsoNumber->getCurrencyCode($currencyNumber));
    }

    /**
     * @param string $currencyNumber
     *
     * @dataProvider getCurrencyCodeExceptionProvider
     */
    public function testGetCurrencyCodeException($currencyNumber)
    {
        $this->expectException(MoneyException::class);
        $currencyIsoNumber = new CurrencyIsoNumber();
        $currencyIsoNumber->getCurrencyCode($currencyNumber);
    }

    /**
     * @param string $currencyCode
     * @param string $expectedCurrencyCode
     *
     * @dataProvider getCurrencyNumberProvider
     */
    public function testGetCurrencyNumber($currencyCode, $expectedCurrencyCode)
    {
        $currencyIsoNumber = new CurrencyIsoNumber();
        $this->assertEquals($expectedCurrencyCode, $currencyIsoNumber->getCurrencyNumber($currencyCode));
    }

    /**
     * @param string $currencyCode
     *
     * @dataProvider getCurrencyNumberExceptionProvider
     */
    public function testGetCurrencyNumberException($currencyCode)
    {
        $this->expectException(MoneyException::class);
        $currencyIsoNumber = new CurrencyIsoNumber();
        $currencyIsoNumber->getCurrencyNumber($currencyCode);
    }

    /**
     * @param mixed $currencyNumber
     *
     * @dataProvider getCurrencyCodeMessageProvider
     */
    public function testGetCurrencyCodeReportsTheNumber($currencyNumber, string $expectedMessage)
    {
        try {
            (new CurrencyIsoNumber())->getCurrencyCode($currencyNumber);
            $this->fail('MoneyException expected');
        } catch (MoneyException $exception) {
            $this->assertSame($expectedMessage, $exception->getMessage());
        }
    }

    /**
     * @return array[]
     */
    public function getCurrencyCodeMessageProvider()
    {
        return [
            'unknown number' => ['001', 'Currency ISO number (001) not exist'],
            'unknown integer' => [1, 'Currency ISO number (1) not exist'],
            'null' => [null, 'Currency ISO number () not exist'],
            'empty string' => ['', 'Currency ISO number () not exist'],
            'true' => [true, 'Currency ISO number (1) not exist'],
            'false' => [false, 'Currency ISO number () not exist'],
            'leading space' => [' 978', 'Currency ISO number ( 978) not exist'],
            'leading zero' => ['0978', 'Currency ISO number (0978) not exist'],
            'quote' => ["it's", "Currency ISO number (it's) not exist"],
            'format specifier' => ['%s', 'Currency ISO number (%s) not exist'],
            'non-ASCII text' => ['978 €', 'Currency ISO number (978 €) not exist'],
            'line feed and carriage return' => ["97\n8\r", 'Currency ISO number (97\\n8\\r) not exist'],
            'null byte' => ["\0", 'Currency ISO number (\\000) not exist'],
            'delete character' => ["9\x7f", 'Currency ISO number (9\\177) not exist'],
            'tab' => ["9\t", 'Currency ISO number (9\\t) not exist'],
            'backslash' => ['x\\y', 'Currency ISO number (x\\\\y) not exist'],
        ];
    }

    /**
     * @param mixed $currencyNumber
     *
     * @dataProvider knownCurrencyNumberProvider
     */
    public function testGetCurrencyCodeAcceptsANumberOfAnyScalarType($currencyNumber, string $expectedCode)
    {
        $this->assertSame($expectedCode, (new CurrencyIsoNumber())->getCurrencyCode($currencyNumber));
    }

    /**
     * @return array[]
     */
    public function knownCurrencyNumberProvider()
    {
        return [
            'string' => ['978', 'EUR'],
            'integer' => [978, 'EUR'],
            'integer of XXX' => [999, 'XXX'],
        ];
    }

    /**
     * @param mixed $currencyCode
     *
     * @dataProvider getCurrencyNumberMessageProvider
     */
    public function testGetCurrencyNumberReportsTheCode($currencyCode, string $expectedMessage)
    {
        try {
            (new CurrencyIsoNumber())->getCurrencyNumber($currencyCode);
            $this->fail('MoneyException expected');
        } catch (MoneyException $exception) {
            $this->assertSame($expectedMessage, $exception->getMessage());
        }
    }

    /**
     * @return array[]
     */
    public function getCurrencyNumberMessageProvider()
    {
        return [
            'unknown code' => ['BUR', 'Currency ISO code (BUR) not exist'],
            'lowercase code' => ['eur', 'Currency ISO code (eur) not exist'],
            'integer' => [123, 'Currency ISO code (123) not exist'],
            'null' => [null, 'Currency ISO code () not exist'],
            'empty string' => ['', 'Currency ISO code () not exist'],
            'true' => [true, 'Currency ISO code (1) not exist'],
            'leading space' => [' EUR', 'Currency ISO code ( EUR) not exist'],
            'quote' => ["it's", "Currency ISO code (it's) not exist"],
            'format specifier' => ['%d', 'Currency ISO code (%d) not exist'],
            'non-ASCII text' => ['EUR €', 'Currency ISO code (EUR €) not exist'],
            'line feed' => ["EU\nR", 'Currency ISO code (EU\\nR) not exist'],
            'delete character' => ["E\x7f", 'Currency ISO code (E\\177) not exist'],
            'backslash' => ['x\\y', 'Currency ISO code (x\\\\y) not exist'],
        ];
    }

    /**
     * @return array
     */
    public function getCurrencyCodeProvider()
    {
        return [
            ['051', 'AMD'],
            ['032', 'ARS'],
            ['978', 'EUR'],
            ['826', 'GBP'],
        ];
    }

    /**
     * @return array
     */
    public function getCurrencyCodeExceptionProvider()
    {
        return [
            ['001'],
            ['099'],
            ['444'],
            ['741'],
        ];
    }

    /**
     * @return array
     */
    public function getCurrencyNumberProvider()
    {
        return [
            ['NOK', '578'],
            ['AUD', '036'],
            ['EUR', '978'],
            ['TRY', '949'],
        ];
    }

    /**
     * @return array
     */
    public function getCurrencyNumberExceptionProvider()
    {
        return [
            ['BUR'],
            ['ZIX'],
            ['MED'],
        ];
    }
}
