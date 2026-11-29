<?php

declare(strict_types=1);

namespace App\Enums;

/** Minutes a link URL stays valid */
enum OAuthLinkLifetime: int
{
    case FifteenMinutes = 15;
    case OneHour = 60;
    case OneDay = 1440;
}
