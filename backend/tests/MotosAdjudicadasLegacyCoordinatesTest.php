<?php

require_once dirname(__DIR__) . '/core/EnvLoader.php';
require_once dirname(__DIR__) . '/core/DatabaseCliSupport.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Model.php';
require_once dirname(__DIR__) . '/models/MotosAdjudicadas.php';

use Models\MotosAdjudicadas;
use PHPUnit\Framework\TestCase;

final class MotosAdjudicadasLegacyCoordinatesTest extends TestCase
{
    public function testDescartaMarcadoresYCoordenadasFueraDeRangoAntesDeLegacy(): void
    {
        $reflection = new ReflectionClass(MotosAdjudicadas::class);
        $model = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('normalizarCoordenadaLegacy');
        $method->setAccessible(true);

        self::assertNull($method->invoke($model, 'N', -90.0, 90.0));
        self::assertNull($method->invoke($model, '\\N', -90.0, 90.0));
        self::assertNull($method->invoke($model, 'NA', -90.0, 90.0));
        self::assertNull($method->invoke($model, '91.0000', -90.0, 90.0));
        self::assertNull($method->invoke($model, '-181', -180.0, 180.0));
        self::assertSame('19.432608', $method->invoke($model, '19.432608', -90.0, 90.0));
        self::assertSame('-99.133209', $method->invoke($model, '-99.133209', -180.0, 180.0));
    }
}
