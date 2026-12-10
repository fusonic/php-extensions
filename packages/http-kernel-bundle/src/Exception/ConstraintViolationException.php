<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\HttpKernelBundle\Exception;

use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Wraps a {@see ConstraintViolationListInterface} into an exception. The intended usage of this exception is
 * to throw this exception with the results of calling `validate` on the
 * validator ({@see \Symfony\Component\Validator\Validator\ValidatorInterface}).
 *
 * The message lists each violation as `` `<property path>`: <message> `` (without the path when it is empty), joined with
 * `; `. It uses the PHP property names, as the serializer's name converter is only applied to the normalized response.
 * It adds no invalid values, as they may hold personal data. Violation messages with value placeholders
 * (e.g. `{{ value }}`) still contain them, and property paths can contain keys sent by the client,
 * e.g. `recipients[jane.doe@example.com]` for an array validated with `All`.
 */
class ConstraintViolationException extends \RuntimeException
{
    public const string NAME = 'ConstraintViolation';

    public function __construct(private readonly ConstraintViolationListInterface $constraintViolationList)
    {
        $messages = [];

        foreach ($constraintViolationList as $constraintViolation) {
            $propertyPath = $constraintViolation->getPropertyPath();
            $prefix = '' !== $propertyPath ? \sprintf('`%s`: ', $propertyPath) : '';
            $messages[] = $prefix.$constraintViolation->getMessage();
        }

        parent::__construct(\sprintf('%s: %s', self::NAME, implode('; ', $messages)));
    }

    public function getConstraintViolationList(): ConstraintViolationListInterface
    {
        return $this->constraintViolationList;
    }

    public static function fromConstraintViolation(ConstraintViolationInterface $constraintViolation): self
    {
        return new self(new ConstraintViolationList([$constraintViolation]));
    }
}
