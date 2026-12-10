<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\HttpKernelBundle\Tests\Normalizer;

use Fusonic\HttpKernelBundle\Exception\ConstraintViolationException;
use Fusonic\HttpKernelBundle\Normalizer\ConstraintViolationExceptionNormalizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Normalizer\ConstraintViolationListNormalizer;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validation;

final class NormalizerTest extends TestCase
{
    public function testValidationError(): void
    {
        $validator = Validation::createValidator();
        $normalizer = new ConstraintViolationExceptionNormalizer(new ConstraintViolationListNormalizer());

        $violations = $validator->validate('Bernhard', [
            new Length(min: 10),
            new NotBlank(),
        ]);

        self::assertCount(1, $violations);

        $exception = new ConstraintViolationException($violations);

        $result = $normalizer->normalize($exception);

        self::assertSame('ConstraintViolation: This value is too short. It should have 10 characters or more.', $exception->getMessage());

        self::assertSame('https://symfony.com/errors/validation', $result['type']);
        self::assertSame('Validation Failed', $result['title']);
        self::assertSame('This value is too short. It should have 10 characters or more.', $result['detail']);
        self::assertSame('', $result['violations'][0]['propertyPath']);
        self::assertSame(
            'This value is too short. It should have 10 characters or more.',
            $result['violations'][0]['title']
        );
        self::assertSame(
            'This value is too short. It should have {{ limit }} character or more.|This value is too short. It should have {{ limit }} characters or more.',
            $result['violations'][0]['template']
        );
        self::assertSame('"Bernhard"', $result['violations'][0]['parameters']['{{ value }}']);
        // symfony/validator 8.2 passes these parameters as int, older versions as string.
        self::assertSame('10', (string) $result['violations'][0]['parameters']['{{ limit }}']);
        self::assertSame('8', (string) $result['violations'][0]['parameters']['{{ value_length }}']);
        self::assertSame('urn:uuid:9ff3fdc4-b214-49db-8718-39c315e33d45', $result['violations'][0]['type']);
        self::assertSame('TOO_SHORT_ERROR', $result['violations'][0]['errorName']);
    }

    public function testMessageContainsPropertyPathsLikeResponseDetail(): void
    {
        $validator = Validation::createValidator();
        $normalizer = new ConstraintViolationExceptionNormalizer(new ConstraintViolationListNormalizer());

        $violations = $validator->validate(
            ['name' => '', 'address' => ['street' => 'Bernhard']],
            [
                new Collection([
                    'name' => new NotBlank(),
                    'address' => new Collection(['street' => new Length(min: 10)]),
                ]),
                new Count(max: 1),
            ]
        );

        $exception = new ConstraintViolationException($violations);
        $result = $normalizer->normalize($exception);

        self::assertSame(
            'ConstraintViolation: [name]: This value should not be blank.; '
            .'[address][street]: This value is too short. It should have 10 characters or more.; '
            .'This collection should contain 1 element or less.',
            $exception->getMessage()
        );
        self::assertSame('ConstraintViolation: '.str_replace("\n", '; ', $result['detail']), $exception->getMessage());
        self::assertNull($exception->getPrevious());
    }

    public function testValidationErrorWithCodeWithoutErrorName(): void
    {
        // arrange
        $validator = Validation::createValidator();
        $normalizer = new ConstraintViolationExceptionNormalizer(new ConstraintViolationListNormalizer());

        $file = new UploadedFile(__FILE__, 'upload.txt', null, \UPLOAD_ERR_PARTIAL, true);

        // act
        $violations = $validator->validate($file, new File());
        self::assertCount(1, $violations);
        self::assertSame((string) \UPLOAD_ERR_PARTIAL, $violations->get(0)->getCode());

        $result = $normalizer->normalize(new ConstraintViolationException($violations));

        // assert
        self::assertSame('The file was only partially uploaded.', $result['violations'][0]['title']);
        self::assertSame('urn:uuid:'.\UPLOAD_ERR_PARTIAL, $result['violations'][0]['type']);
        self::assertArrayNotHasKey('errorName', $result['violations'][0]);
    }
}
