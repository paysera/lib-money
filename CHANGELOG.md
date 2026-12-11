# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## 2.13.0 - Unreleased
### Fixed
- `Money::mul()`, `Money::div()` and `Money::round()` round a negative result smaller than `0.000001` in size away from zero, as they round a positive one: `(new Money('0.6', 'EUR'))->mul('-0.000001')` gives `-0.000001` instead of `0`, as `mul('0.000001')` gives `0.000001`. `BcMath::round()` used to decide the sign at the scale of the instance, so such a negative counted as zero. Only a negative operand closer to zero than one unit of that scale (`0.000001` for `Money`) rounds differently, and only at a precision of at least that scale, by at most one unit of the precision. On PHP builds whose bcmath prints a signed zero (e.g. 7.4.3), `BcMath::round()` called directly now returns `-0.00` instead of `0.00` for such an operand at a lower precision; `Money` stores it as `0.00`. `floor()` and `ceil()` are unchanged

### Changed
- `new Money()`, `Money::create()` and `Money::createFromNoDelimiterAmount()` reject a boolean, an array, a resource or an object without `__toString()` as the amount with `MoneyException('Amount must be a number, <type> given')`, and `Money::createFromCents()` and `createFromMinorUnits()` reject them with `MoneyException('Amount must be integer')`. `true` used to give `1` (`0.01` in `createFromNoDelimiterAmount()`, cents or minor units) and `false` gave `0.00` in `createFromNoDelimiterAmount()`; an array, a resource or an object gave, depending on the entry point and the PHP version, a PHP warning or notice with an amount-format message, a `TypeError` or an `Error`. 2.12.0 kept `createFromNoDelimiterAmount()` as in 2.11.0 for these inputs; this release rejects them there too. Through `MoneyNormalizer`, a boolean or array amount gives `InvalidDataException('Invalid amount specified')`: a JSON `"amount": true` used to become `1`, and an array gave a `TypeError` on PHP 8
- A currency that is a boolean, an array, a resource or an object without `__toString()` is rejected with `MoneyException('Unsupported currency: <type>')` by `new Money()`, the factories and `Money::getFraction()`. They were already rejected, with a different message: `true` as `Unsupported currency: 1`, `false` as `Unsupported currency: `, and an array, a resource or an object as `Unsupported currency: ` after a PHP warning on PHP 7, while an array, a resource or an object gave a `TypeError` on PHP 8. A missing currency keeps `Unsupported currency: `
- A leading `+` is not stored: `new Money('+5')` holds `5`, so `negate()` gives `-5` instead of throwing, and `formatAmount()`, `getAsString()`, `getArrayRepresentation()` and `MoneyNormalizer::mapFromEntity()` print `5.00` instead of `+5.00`
- A zero amount is stored without a sign and keeps its decimals: `-0.00` and `+0.00` hold `0.00`, `-0` and `+0` hold `0`. This covers input such as `new Money('-0.00')` and `createFromNoDelimiterAmount('-0')`, and zero results of arithmetic, which some bcmath builds return signed (`round()` of `-0.004` gives `-0.00` on PHP 7.4.3). For these zero amounts `formatAmount()` and the outputs above print `0.00` instead of `-0.00`; a negative amount below the smallest unit, such as `-0.001`, still prints `-0.00`
- `new Money()` accepts a float that PHP writes in scientific notation, by the rule `mul()` and `div()` use since 2.12.0: `0.00001` gives `0.00001`, `1.0E+15` gives `1000000000000000`, and a float of at least `1` whose printed digits are not exact (e.g. `123456789012345.0` with the default `precision=14`) is rejected with `MoneyException('Invalid amount: …')`. Both used to be rejected with `Amount has invalid chars`. Every other float gives the same amount as before
- `getAmount()` of `+5` and `5` are now identical (`===`), and so are those of `-0.00` and `0.00`, so `assertEquals()` on such `Money` objects passes
- `Money::createFromNoDelimiterAmount()` rejects a fraction whose integer part is above `Money::MAX_NO_DELIMITER_FRACTION` (30), such as `31`, with `MoneyException('Fraction is out of range: …')`, the message it already gave for a fraction beyond the integer range. `31` used to give an amount with 31 decimals, and a huge fraction such as `PHP_INT_MAX` ran out of memory. A fraction below `31` gives the same amount as before, including `21` and `30.9`
- Every other input gives the same amount as in 2.12.1, apart from the rounding fix under Fixed
- The README says how to pass an exact rate (as a string; a float is read under the `precision` setting) and that `div()` puts no lower limit on the divisor

### Upgrading
- A fraction of 31 or more in `createFromNoDelimiterAmount()` is rejected. This replaces the 2.12.0 sentence that a huge fraction within the integer range (e.g. `PHP_INT_MAX`) still runs out of memory
- A client that sends a boolean amount is rejected where the amount used to be accepted as `1` (or `0.01`)
- Code and tests that expect a leading `+` or `-0` in `getAmount()` or `formatAmount()` get the unsigned form
- JMS Serializer with the bundled mapping (`src/serializer/Money.xml`, `type="string"`) casts the amount to a string before `Money` sees it, so a JSON `true` still becomes `1` on that path. Objects restored with `unserialize()` keep the amount they were stored with

## 2.12.1 - 2026-12-10
### Fixed
- `CurrencyIsoNumber::getCurrencyCode()` and `getCurrencyNumber()` escape ASCII control characters and backslashes in the rejected number or code, as `Money` does since 2.12.0, so a line feed can no longer split a log line. Ordinary input is reported as before
- `Money::createFromNoDelimiterAmount()` escapes a rejected fraction once: `"\\0"` is reported as `'\\0'` instead of `'\\\\0'`, and a quote is no longer escaped: `"a'b"` is reported as `'a'b'`

### Changed
- The `@internal` constants `Money::INTEGER_PATTERN`, `SIGNED_INTEGER_PATTERN`, `SIGNED_DECIMAL_PATTERN`, `DECIMAL_PATTERN` and `OPERAND_PATTERN` and the `@internal` method `Money::castStringable()`, all added in 2.12.0, are removed from `Money`
- No amount changes: every input that 2.12.0 turned into an amount gives the same amount

### Upgrading from 2.4 to 2.11
- This release also brings every change of 2.12.0, listed below. Among them: an amount or operand ending in a line feed is rejected, `mul()` and `div()` reject an operand that is not a number, `Money::createFromNoDelimiterAmount()` with a fraction of `0` or `null` keeps every digit, and `MoneyFactory::create()` rejects a boolean amount
- `Money` accepts the currencies added since: `SSP` since 2.10.0 and `MRU` since 2.6.0. Code that relies on `Money` rejecting them has to check the currency itself

## 2.12.0 - 2026-11-09
### Fixed
- An amount or operand ending in a line feed is now rejected instead of silently becoming `0`. `"12.34\n"` and `"1234\n"` used to pass validation and then count as `0` in bcmath on PHP 7, or throw `ValueError` on PHP 8; `Money::createFromNoDelimiterAmount("1234\n")` counted the line feed as a digit and gave `123.4\n`, a tenth of the amount. Affected public entry points:
  - `new Money()`, `Money::create()`, `Money::createFromCents()`, `Money::createFromMinorUnits()` and `Money::createFromNoDelimiterAmount()` throw `MoneyException`
  - `Money::mul()` and `Money::div()` validate their operand and throw `MoneyException` (on PHP 7, `div("2\n")` used to return `0` with a division-by-zero warning)
  - `MoneyFactory::create()` throws `MoneyException`, and `MoneyFactory::createFromCents()` throws Maba's `InvalidNumberException`, the classes they already threw for an invalid amount
  - `MoneyNormalizer::mapToEntity()`, `mapFromAmount()`, `mapFromCents()` and `mapFromMinorUnits()` throw `InvalidDataException('Invalid amount specified')`

  Amounts read line by line (e.g. with `fgets`) must be trimmed before they are passed in.
- `Money::mul()` and `Money::div()` pass a float operand to bcmath in plain decimal notation, with the same significant digits PHP itself prints for the float under the current `precision` setting (14 by default) and independent of the locale. A float that PHP writes in scientific notation under the current `precision` (with the default 14: below `1e-4` or at least `1e14`, e.g. `3.5E-5`, `1.5E+14`) used to count as `0` on PHP 7 and throw `ValueError` on PHP 8; it now gives the result for that float. A float below `1` uses those digits (`3.5E-5` as `0.000035`, and `0.0035 / 100`, stored as `3.5000000000000004E-5`, also as `0.000035`), as every float written in plain notation always has. A float of at least `1` gives the result when those digits are exact (`1.5E+14` as `150000000000000`) and throws `MoneyException` when they are not (e.g. `123456789012345.0` with the default `precision=14`, or `12.345` with `precision=1`), instead of silently losing digits of its integer part. The same applies on PHP 7 under a locale with a decimal comma, where every float was written as e.g. `1,5`. Every other float gives the same result as before, under any `precision` setting. Only `mul()` and `div()` convert floats: `new Money()` still rejects a float PHP writes in scientific notation, e.g. `new Money(1.0E+15)`
- `Money::createFromNoDelimiterAmount()` with a fraction of `0` keeps every digit: `('1234', 'JPY', 0)` used to give `0.1234`. So does a fraction that counts as `0`: `null`, `false`, `'-0'` and `-0.0` (`('5', 'EUR', null)` used to give `0.5`), and so does a fraction between `0` and `1` (`0.5`, `'0.5'`, `0.9`), which used to give `0.1234` for `'1234'`
- `Money::createFromNoDelimiterAmount()` accepts a leading `+` and drops it: `"+5"` gives `0.05` (it used to fail with `Amount has invalid chars: 0.+5`), and `"+1234"` gives `12.34` (it used to keep the sign: `getAmount()` returned `+12.34`, the same value)

### Changed
- `Money::createFromNoDelimiterAmount()` checks the amount before padding it with zeros and reports the value it was given (`Invalid amount without delimiter: …`). The amount is still cast to a string first, as before, so an array, an object without `__toString()` and a boolean give the same result as in 2.11.0 (for an array, the `MoneyException` now carries this message). A sign with no digits (`"-"`, `"+"`) is rejected; `"-"` used to give `-0.00`
- `MoneyFactory::create()` rejects an array, an object without `__toString()` or a boolean amount, and a currency other than `null` that is neither a string nor an object with `__toString()`, with `MoneyException`, the class it already threw for an invalid amount or an unsupported currency. An array or an object without `__toString()` used to give a PHP warning or error, and `true` used to give `1`. An amount object with `__toString()` is accepted, as by `mul()`/`div()`, and a currency object with `__toString()` still works
- `MoneyFactory::createFromCents()` checks its input with the number pattern of Maba's `NumberValidator`, anchored at the true end of the string, so, compared with the default Maba math, which already validated its input with that pattern, the only numbers it newly rejects are those ending in a line feed: `"1050.00"` still gives `10.50`, `"12.5"` still gives `0.125`, and `"+500"` is still rejected. It also rejects a boolean (`true` used to give `0.01`) and accepts an object with `__toString()`, as `Money::createFromCents()` does (it used to throw `Given number is not scalar`). Invalid input throws Maba's `InvalidNumberException`, the class it already threw, now always with the message `Amount in cents must be a number` (it used to carry Maba's own message, e.g. `Invalid number +500`)
- `Money::mul()` and `Money::div()` reject a string operand that is not a number (a trailing line feed, a decimal comma such as `"2,5"`, a sign or a point with no digits: `'+'`, `'-'`, `'.'`), an array, an object without `__toString()`, and `NAN`/`INF`. An array or an object without `__toString()` used to give `0` with a warning from `mul()` and `div()` on PHP 7 (a `TypeError` on PHP 8), except that `div()` with an empty array threw the same `\Exception('Right operand is empty/zero!')` as `div(null)` below. On PHP 7 bcmath read all of these strings as `0`, so `mul()` gave `0` and `div()` gave a division-by-zero warning. On PHP 8 a line feed or a decimal comma threw `ValueError`, while a lone sign or point was still read as `0` (`mul()` gave `0`, `div()` threw `DivisionByZeroError`). Integers, `".5"`, `"5."` and stringable objects still work, and `null`, `false` and `''` (also from a stringable object) still count as `0`. `div(null)`, `div('')` and `div()` with a stringable object that gives `''` now throw `MoneyException('Division by zero')`, like `div(false)` and `div('0')`; the first two used to throw a plain `\Exception('Right operand is empty/zero!')` from the library's deprecated `BcMath`, and the last PHP's `DivisionByZeroError` on PHP 8 (a division-by-zero warning on PHP 7)
- `Money::createFromNoDelimiterAmount()` rejects, with `MoneyException`, a negative fraction, `INF`, `NAN`, a fraction beyond the integer range (e.g. `1.0E+19`, `'99999999999999999999'`), and a fraction that is not a number (e.g. `''`, `'0x2'` or an array). None of these gave a correct amount before, except that PHP 7 read a string that only starts with a number, such as `'2abc'`, as that number, with a notice. On PHP 8 they threw `ValueError` or `TypeError`. On PHP 7 a negative fraction gave a wrong amount with a warning (`('1234', 'EUR', -1)` gave `1.234`), a non-numeric string gave one too (`0.1234`), `INF`, `NAN` and most fractions beyond the integer range threw `MoneyException('Amount has invalid chars: …')` and an array threw `Error`. Every other fraction not listed under Fixed gives the same amount as in 2.11.0, including `2.5`, `'2.0'`, `'+2'`, `"2\n"`, `true` and `21`; `2.5` (PHP 8.1+) and `"2\n"` (PHP 7) no longer raise warnings. A huge fraction within the integer range (e.g. `PHP_INT_MAX`) still runs out of memory, as in 2.11.0
- `MoneyException` messages thrown by `Money` escape ASCII control characters and backslashes in the rejected amount, operand or currency (`"12.34\n"` is reported as `12.34\n`), so an ASCII line feed or carriage return can no longer split a log line; other characters, such as `U+2028`, are passed through unchanged. Messages from `CurrencyIsoNumber` are unchanged

## 2.11.0 - 2026-09-30
### Added
- Add Symfony 7.4 support

## 2.10.0 - 2025-04-23
### Added
- South Sudanese pound currency money fraction

## 2.9.0 - 2024-12-16
### Added
- Add Symfony 6 support

## 2.8.0 - 2023-04-20
### Removed
- Drop support for PHP 5.6

### Changed
- Mark `Money::setAmount()` as `@internal`
- Mark `Money::setCurrency()` as `@internal`
- Mark `Money::setAmountInCents()` as `@internal`
- Mark `Money::setAmountInMinorUnits()` as `@internal`
- Update PHPUnit version
- Migrate from Travis CI to GitHub Actions

### Deprecated
- Deprecate `Money::setAmountInCents()` in favor of `Money::setAmountInMinorUnits()`
- Deprecate `Money::getAmountInCents()` in favor of `Money::getAmountInMinorUnits()`

## 2.7.0 - 2023-04-05
### Added
- Add license (#21)
- Add missing soft dependencies (#22)

### Changed
- Switch to PSR-4 autoloader (#23)

## 2.6.0 - 2021-09-13
### Added
- Mauritanian Ouguiya currency iso number
- Mauritanian Ouguiya currency money fraction

## 2.5.0 - 2020-09-25
### Added
- Added Money::createFromMinorUnits to return Money object from minor units
- Added MoneyNormalizer::mapFromMinorUnits to map a Money object from minor units
### Deprecated
- Deprecated Money::createFromCents - more abstract Money::createFromMinorUnits is to be used instead 
- Deprecated MoneyNormalizer::mapFromCents - MoneyNormalizer::mapFromMinorUnits is to be used instead
## 2.4.3 - 2020-09-25
### Changed
- Changed Money::clearAmountValue does not use float anymore for higher precision

## 2.4.2 - 2020-09-23
### Changed
- Changed Money::clearAmountValue clearing capabilities

## 2.4.1 - 2020-08-14
### Changed
- Changed Money::clearAmountValue return from float to string

## 2.4.0 - 2020-07-28
### Changed
- Updated `XAU` fractions

## 2.3.1 - 2020-03-21
### Changed
- Updated `maba/monetary` version

## 2.3.0 - 2020-03-21
### Added
- Added `XAU`, `XAG`, `XPT` as currencies

### Changed
- `\Evp\Component\Money\MoneyException` will extend `\InvalidArgumentException` instead of `\Exception`
- `\Evp\Component\Money\MoneyException` will be thrown instead of `\InvalidArgumentException`

## 2.2.0
### Added
- Venezuelan bolivar currency money fraction

## 2.1.0
### Added
- Venezuelan bolivar currency iso number

## 2.0.0
### Changed
- MoneyNormalizer will now format amount taking into consideration the currency's decimal places.
If Money object was used with numbers beyond the currency's decimal places this will cause truncation. 
See an example below. 

Old behavior:
````
{
  "amount": "42.421234",
  "currency": "EUR"
}
````

New behavior:
````
{
  "amount": "42.42",
  "currency": "EUR"
}
````


## 1.6.2
### Added
- Released to public
