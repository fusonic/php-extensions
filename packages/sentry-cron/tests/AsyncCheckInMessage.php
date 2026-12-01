<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\SentryCron\Tests;

use Fusonic\SentryCron\AsyncCheckInScheduleEventInterface;
use Fusonic\SentryCron\AsyncCheckInScheduleEventTrait;

final class AsyncCheckInMessage implements AsyncCheckInScheduleEventInterface
{
    use AsyncCheckInScheduleEventTrait;

    public function __construct(
        public int $offset = 0,
    ) {
    }
}
