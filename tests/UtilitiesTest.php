<?php

declare(strict_types=1);

/**
 * This file is part of the FluentPDO package.
 *
 * FluentPDO is a quick and light PHP library for rapid query building. It features a smart join builder, which automatically creates table joins.
 *
 * For more information see readme.md
 *
 * @link      https://github.com/VitexSoftware/fluentpdo
 * @author    Chris Bornhoft, start@env.ms
 * @copyright 2012-2020 envms - Chris Bornhoft, Marek Lichtner
 * @license   https://www.gnu.org/licenses/gpl-3.0.en.html GNU General Public License, version 3.0
 *
 * (G) 2025-2026 Vítězslav Dvořák <info@vitexsoftware.cz>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require __DIR__.'/_resources/init.php';

use Envms\FluentPDO\Query;
use Envms\FluentPDO\Utilities;
use PHPUnit\Framework\TestCase;

/**
 * Class UtilitiesTest.
 */
class UtilitiesTest extends TestCase
{
    protected Envms\FluentPDO\Query $fluent;

    protected function setUp(): void
    {
        global $pdo;

        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_BOTH);

        $this->fluent = new Query($pdo);
    }

    public function testFluentUtil(): void
    {
        $value = Utilities::toUpperWords('one');
        $value2 = Utilities::toUpperWords(' one ');
        $value3 = Utilities::toUpperWords('oneTwo');
        $value4 = Utilities::toUpperWords('OneTwo');
        $value5 = Utilities::toUpperWords('oneTwoThree');
        $value6 = Utilities::toUpperWords(' oneTwoThree ');

        self::assertEquals('ONE', $value);
        self::assertEquals('ONE', $value2);
        self::assertEquals('ONE TWO', $value3);
        self::assertEquals('ONE TWO', $value4);
        self::assertEquals('ONE TWO THREE', $value5);
        self::assertEquals('ONE TWO THREE', $value6);
    }

    public function testFormatQuery(): void
    {
        $query = $this->fluent
            ->from('user')
            ->where('id > ?', 0)
            ->orderBy('name');

        $formattedQuery = Utilities::formatQuery($query->getQuery(false));

        self::assertEquals("SELECT user.*\nFROM user\nWHERE id > ?\nORDER BY name", $formattedQuery);
    }

    public function testConvertToNativeType(): void
    {
        $query = $this->fluent
            ->from('user')
            ->select(null)
            ->select(['id'])
            ->where('name', 'Marek')
            ->execute();

        $returnRow = $query->fetch();
        $forceInt = Utilities::stringToNumeric($query, $returnRow);

        self::assertEquals(['id' => '1'], $returnRow);
        self::assertEquals(['id' => 1], $forceInt);
    }

    public function testConvertSqlWriteValues(): void
    {
        $valueArray = Utilities::convertSqlWriteValues(['string', 1, 2, false, true, null, 'false']);
        $value1 = Utilities::convertSqlWriteValues(false);
        $value2 = Utilities::convertSqlWriteValues(true);

        self::assertEquals(['string', 1, 2, 0, 1, null, 'false'], $valueArray);
        self::assertEquals(0, $value1);
        self::assertEquals(1, $value2);
    }

    public function testisCountable(): void
    {
        $selectQuery = $this->fluent
            ->from('user')
            ->select(null)
            ->select(['id'])
            ->where('name', 'Marek');

        $deleteQuery = $this->fluent
            ->deleteFrom('user')
            ->where('id', 1);

        self::assertTrue(Utilities::isCountable($selectQuery));
        self::assertFalse(Utilities::isCountable($deleteQuery));
    }
}
