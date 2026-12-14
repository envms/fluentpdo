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

require __DIR__.'/../_resources/init.php';

use Envms\FluentPDO\Query;
use PHPUnit\Framework\TestCase;

/**
 * Class UpdateTest.
 *
 * @covers \Envms\FluentPDO\Queries\Update
 */
class UpdateTest extends TestCase
{
    protected Query $fluent;

    protected function setUp(): void
    {
        global $pdo;

        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_BOTH);

        $this->fluent = new Query($pdo);
    }

    public function testUpdate(): void
    {
        $query = $this->fluent->update('country')->set('name', 'aikavolS')->where('id', 1);
        $query->execute();

        $query2 = $this->fluent->from('country')->where('id', 1);

        self::assertEquals('UPDATE country SET name = ? WHERE id = ?', $query->getQuery(false));
        self::assertEquals(['0' => 'aikavolS', '1' => '1'], $query->getParameters());

        $row = $query2->fetch();
        $row['details'] = json_decode($row['details'], true);
        self::assertEquals(['id' => 1, 'name' => 'aikavolS', 'details' => ['gdp' => 90.75, 'pop' => 5456300, 'name' => 'Slovensko']], $row);

        $this->fluent->update('country')->set('name', 'Slovakia')->where('id', 1)->execute();
        $query3 = $this->fluent->from('country')->where('id', 1);

        $row3 = $query3->fetch();
        $row3['details'] = json_decode($row3['details'], true);
        self::assertEquals(['id' => 1, 'name' => 'Slovakia', 'details' => ['gdp' => 90.75, 'pop' => 5456300, 'name' => 'Slovensko']], $row3);
    }

    public function testUpdateLiteral(): void
    {
        $query = $this->fluent->update('article')->set('published_at', new Envms\FluentPDO\Literal('NOW()'))->where('user_id', 1);

        self::assertEquals('UPDATE article SET published_at = NOW() WHERE user_id = ?', $query->getQuery(false));
        self::assertEquals(['0' => '1'], $query->getParameters());
    }

    public function testUpdateFromArray(): void
    {
        $query = $this->fluent->update('user')->set(['name' => 'keraM', '`type`' => 'author'])->where('id', 1);

        self::assertEquals('UPDATE user SET name = ?, `type` = ? WHERE id = ?', $query->getQuery(false));
        self::assertEquals([0 => 'keraM', 1 => 'author', 2 => '1'], $query->getParameters());
    }

    public function testUpdateLeftJoin(): void
    {
        $query = $this->fluent->update('user')
            ->outerJoin('country ON country.id = user.country_id')
            ->set(['name' => 'keraM', '`type`' => 'author'])
            ->where('id', 1);

        self::assertEquals(
            'UPDATE user OUTER JOIN country ON country.id = user.country_id SET name = ?, `type` = ? WHERE id = ?',
            $query->getQuery(false),
        );
        self::assertEquals([0 => 'keraM', 1 => 'author', 2 => '1'], $query->getParameters());
    }

    public function testUpdateSmartJoin(): void
    {
        $query = $this->fluent->update('user')
            ->set(['type' => 'author'])
            ->where('country.id', 1);

        self::assertEquals(
            'UPDATE user LEFT JOIN country ON country.id = user.country_id SET type = ? WHERE country.id = ?',
            $query->getQuery(false),
        );
        self::assertEquals([0 => 'author', 1 => '1'], $query->getParameters());
    }

    public function testUpdateOrderLimit(): void
    {
        $query = $this->fluent->update('user')
            ->set(['type' => 'author'])
            ->where('id', 2)
            ->orderBy('name')
            ->limit(1);

        self::assertEquals('UPDATE user SET type = ? WHERE id = ? ORDER BY name LIMIT 1', $query->getQuery(false));
        self::assertEquals([0 => 'author', 1 => '2'], $query->getParameters());
    }

    public function testUpdateShortCut(): void
    {
        $query = $this->fluent->update('user', ['type' => 'admin'], 1);

        self::assertEquals('UPDATE user SET type = ? WHERE id = ?', $query->getQuery(false));
        self::assertEquals([0 => 'admin', 1 => '1'], $query->getParameters());
    }

    public function testUpdateZero(): void
    {
        $this->fluent->update('article')->set('content', '')->where('id', 1)->execute();
        $user = $this->fluent->from('article')->where('id', 1)->fetch();

        $printQuery = "ID: {$user['id']} - content: {$user['content']}";

        $this->fluent->update('article')->set('content', 'content 1')->where('id', 1)->execute();

        $user2 = $this->fluent->from('article')->where('id', 1)->fetch();

        $printQuery2 = "ID: {$user2['id']} - content: {$user2['content']}";

        self::assertEquals('ID: 1 - content: ', $printQuery);
        self::assertEquals('ID: 1 - content: content 1', $printQuery2);
    }

    public function testUpdateWhere(): void
    {
        $query = $this->fluent->update('users')
            ->set('`users`.`active`', 1)
            ->where('`country`.`name`', 'Slovakia')
            ->where('`users`.`name`', 'Marek');

        $query2 = $this->fluent->update('users')
            ->set('[users].[active]', 1)
            ->where('[country].[name]', 'Slovakia')
            ->where('[users].[name]', 'Marek');

        self::assertEquals(
            'UPDATE users LEFT JOIN country ON country.id = users.country_id SET `users`.`active` = ? WHERE `country`.`name` = ? AND `users`.`name` = ?',
            $query->getQuery(false),
        );
        self::assertEquals([0 => '1', 1 => 'Slovakia', 2 => 'Marek'], $query->getParameters());
        self::assertEquals(
            'UPDATE users LEFT JOIN country ON country.id = users.country_id SET [users].[active] = ? WHERE [country].[name] = ? AND [users].[name] = ?',
            $query2->getQuery(false),
        );
        self::assertEquals([0 => '1', 1 => 'Slovakia', 2 => 'Marek'], $query2->getParameters());
    }

    public function testUpdateNamedParameters(): void
    {
        $query = $this->fluent->update('users')
            ->set('`users`.`active`', [':active' => 1])
            ->where('`country`.`name` = :country', [':country' => 'Slovakia']);

        self::assertEquals(
            'UPDATE users LEFT JOIN country ON country.id = users.country_id SET `users`.`active` = :active WHERE `country`.`name` = :country',
            $query->getQuery(false),
        );
        self::assertEquals([':active' => '1', ':country' => 'Slovakia'], $query->getParameters());
    }
}
