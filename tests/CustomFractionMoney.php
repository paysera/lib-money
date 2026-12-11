<?php

declare(strict_types=1);

namespace Evp\Component\Money\Tests;

use Evp\Component\Money\Money;

class CustomFractionMoney extends Money
{
    /**
     * @var array<string, int>
     */
    protected static $fractions = ['ABC' => 3];
}
