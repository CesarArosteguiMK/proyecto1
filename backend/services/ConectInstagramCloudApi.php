<?php

namespace Services;

use Models\ConectInstagram;

/** Punto único para la futura comunicación con Instagram Messaging. */
final class ConectInstagramCloudApi
{
    public function estado(): array { return (new ConectInstagram())->estado(); }
}
