<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\HttpKernelBundle\Tests\Normalizer;

use Fusonic\HttpKernelBundle\Exception\InvalidEnumException;
use Fusonic\HttpKernelBundle\Normalizer\DecoratedBackedEnumNormalizer;
use Fusonic\HttpKernelBundle\Tests\Dto\ExampleEnum;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;

final class DecoratedBackedEnumNormalizerTest extends TestCase
{
    public function testInvalidValueIsNotInMessage(): void
    {
        $normalizer = new DecoratedBackedEnumNormalizer(new BackedEnumNormalizer());

        $exception = null;

        try {
            $normalizer->denormalize('jane.doe@example.com', ExampleEnum::class, null, ['deserialization_path' => 'status']);
        } catch (InvalidEnumException $e) {
            $exception = $e;
        }

        self::assertNotNull($exception);
        self::assertSame(\sprintf('Invalid enum value for %s.', ExampleEnum::class), $exception->getMessage());
        self::assertSame('jane.doe@example.com', $exception->data);
        self::assertSame('status', $exception->propertyPath);
    }
}
