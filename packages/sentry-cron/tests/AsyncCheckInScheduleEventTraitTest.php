<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\SentryCron\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Transport\Serialization\Serializer;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

final class AsyncCheckInScheduleEventTraitTest extends TestCase
{
    /**
     * @return iterable<string, array{SerializerInterface}>
     */
    public static function transportSerializers(): iterable
    {
        yield 'php serializer' => [new PhpSerializer()];

        yield 'symfony serializer' => [Serializer::create()];
    }

    #[DataProvider('transportSerializers')]
    public function testTransportSerializerKeepsCheckInState(SerializerInterface $serializer): void
    {
        $message = new AsyncCheckInMessage(offset: 100)
            ->setCheckInId('checkin_1')
            ->markAsLast()
            ->markAsFailed();

        $decoded = $this->roundTrip($serializer, $message);

        self::assertSame('checkin_1', $decoded->getCheckInId());
        self::assertTrue($decoded->isLast());
        self::assertTrue($decoded->hasFailed());
        self::assertSame(100, $decoded->offset);
    }

    #[DataProvider('transportSerializers')]
    public function testTransportSerializerKeepsUnsetCheckInState(SerializerInterface $serializer): void
    {
        $decoded = $this->roundTrip($serializer, new AsyncCheckInMessage());

        self::assertNull($decoded->getCheckInId());
        self::assertFalse($decoded->isLast());
        self::assertFalse($decoded->hasFailed());
    }

    public function testSettersOverwriteFlags(): void
    {
        $message = new AsyncCheckInMessage()->markAsLast()->markAsFailed();

        $message->setLast(false)->setFailed(false);

        self::assertFalse($message->isLast());
        self::assertFalse($message->hasFailed());
    }

    private function roundTrip(SerializerInterface $serializer, AsyncCheckInMessage $message): AsyncCheckInMessage
    {
        $decoded = $serializer->decode($serializer->encode(new Envelope($message)))->getMessage();
        self::assertInstanceOf(AsyncCheckInMessage::class, $decoded);

        return $decoded;
    }
}
