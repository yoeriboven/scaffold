<?php

declare(strict_types=1);

use App\Support\Flash\FlashNotifier;

function toast(): FlashNotifier
{
    return app(FlashNotifier::class);
}
