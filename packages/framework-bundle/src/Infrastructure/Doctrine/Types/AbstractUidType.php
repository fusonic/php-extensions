<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Symfony\Bridge\Doctrine\Types\AbstractUidType as DoctrineBridgeAbstractUidType;
use Symfony\Component\Uid\AbstractUid;

abstract class AbstractUidType extends DoctrineBridgeAbstractUidType
{
    #[\Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getGuidTypeDeclarationSQL($column);
    }

    #[\Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof AbstractUid) {
            return $value->toRfc4122();
        }

        // Strings are validated by the parent, which converts them to binary on platforms without a native GUID type
        $databaseValue = parent::convertToDatabaseValue($value, $platform);

        return null === $databaseValue ? null : $this->getUidClass()::fromString($databaseValue)->toRfc4122();
    }
}
