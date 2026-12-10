<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\HttpKernelBundle\Exception;

class InvalidEnumException extends \InvalidArgumentException
{
    /**
     * The message does not contain the invalid value, as it may hold personal data. Use `$data` to read it.
     *
     * @param class-string<\UnitEnum>|string $enumClass
     */
    public function __construct(
        public readonly string $enumClass,
        public readonly mixed $data,
        public readonly ?string $propertyPath,
    ) {
        parent::__construct(\sprintf('Invalid enum value for %s.', $enumClass));
    }
}
