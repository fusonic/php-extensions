<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\FrameworkBundle\Tests\Unit\Infrastructure\Doctrine\Types;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\AbstractUidType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Doctrine\Types\AbstractUidType as DoctrineBridgeAbstractUidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class AbstractUidTypeTest extends TestCase
{
    private const string DUMMY_UUID = '0195820d-38da-7972-adbe-474a038c4a66';

    /**
     * Simulated type class extending the abstract {@see AbstractUidType} class.
     */
    private AbstractUidType $type;

    protected function setUp(): void
    {
        $this->type = new class extends AbstractUidType {
            protected function getUidClass(): string
            {
                return UuidV7::class;
            }

            /**
             * @deprecated Compatibility layer for doctrine/dbal 3.x
             */
            public function getName(): string
            {
                return 'uuid';
            }
        };
    }

    #[DataProvider('provideSqlDeclarations')]
    public function testGetSqlDeclaration(AbstractPlatform $platform, string $expectedDeclaration): void
    {
        // act
        $sqlDeclaration = $this->type->getSQLDeclaration([], $platform);

        // assert
        self::assertSame($expectedDeclaration, $sqlDeclaration);
    }

    public static function provideSqlDeclarations(): \Generator
    {
        yield 'PostgreSQL' => [new PostgreSQLPlatform(), 'UUID'];

        yield 'SQLite' => [self::getSqlitePlatform(), 'CHAR(36)'];

        yield 'MySQL' => [new MySQLPlatform(), 'CHAR(36)'];

        yield 'MariaDB' => [new MariaDBPlatform(), 'CHAR(36)'];
    }

    #[DataProvider('providePlatforms')]
    public function testUidConvertsToDatabaseValue(AbstractPlatform $platform): void
    {
        // act
        $convertedDatabaseValue = $this->type->convertToDatabaseValue(Uuid::fromString(self::DUMMY_UUID), $platform);

        // assert
        self::assertSame(self::DUMMY_UUID, $convertedDatabaseValue);
    }

    #[DataProvider('providePlatforms')]
    public function testUidStringConvertsToDatabaseValue(AbstractPlatform $platform): void
    {
        // act
        $convertedDatabaseValue = $this->type->convertToDatabaseValue(self::DUMMY_UUID, $platform);

        // assert
        self::assertSame(self::DUMMY_UUID, $convertedDatabaseValue);
    }

    /**
     * Like the parent, UID objects are not validated against {@see DoctrineBridgeAbstractUidType::getUidClass()}.
     */
    #[DataProvider('providePlatforms')]
    public function testUidOfOtherClassConvertsToDatabaseValue(AbstractPlatform $platform): void
    {
        // arrange
        $uuidV4 = '6023b5a3-983a-4591-8106-f3decad262d1';

        // act
        $convertedDatabaseValue = $this->type->convertToDatabaseValue(Uuid::fromString($uuidV4), $platform);

        // assert
        self::assertSame($uuidV4, $convertedDatabaseValue);
    }

    public function testNullConvertsToDatabaseValue(): void
    {
        // act
        $convertedDatabaseValue = $this->type->convertToDatabaseValue(null, new PostgreSQLPlatform());

        // assert
        self::assertNull($convertedDatabaseValue);
    }

    public static function providePlatforms(): \Generator
    {
        yield 'PostgreSQL' => [new PostgreSQLPlatform()];

        yield 'SQLite' => [self::getSqlitePlatform()];

        yield 'MySQL' => [new MySQLPlatform()];

        yield 'MariaDB' => [new MariaDBPlatform()];
    }

    /**
     * Compatibility layer for doctrine/dbal 3.x.
     */
    private static function getSqlitePlatform(): AbstractPlatform
    {
        // We cannot import the class at the top of the file as usual, as the different casing of 'SQL' causes problems
        // when autoloading.
        return class_exists(\Doctrine\DBAL\Platforms\SQLitePlatform::class)
            ? new \Doctrine\DBAL\Platforms\SQLitePlatform()
            : new \Doctrine\DBAL\Platforms\SqlitePlatform(); // @phpstan-ignore class.nameCase
    }
}
