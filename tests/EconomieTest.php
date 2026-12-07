<?php

declare(strict_types=1);

namespace Buget\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EconomieTest extends TestCase
{
    public static function depozite(): array
    {
        return [
            'capitalizare anuală' => [1000, 10, 2, 1210.0],
            'zero ani' => [500, 10, 0, 500.0],
            'dobândă zero' => [500, 0, 3, 500.0],
            'rotunjire la bani' => [10.05, 2, 1, 10.25],
        ];
    }

    #[DataProvider('depozite')]
    public function testDobanda(float $capital, float $rata, int $ani, float $sold): void
    {
        self::assertSame($sold, calculeazaSoldFinal($capital, $rata, $ani));
    }

    public static function cosuri(): array
    {
        return [[100, 125, 25.0], [125, 100, -20.0], [100, 100, 0.0], [100, 0, -100.0]];
    }

    #[DataProvider('cosuri')]
    public function testInflatie(float $vechi, float $nou, float $procent): void
    {
        self::assertSame($procent, calculeazaInflatiaCosului($vechi, $nou));
    }

    public static function costuriInvalide(): array
    {
        return [[0, 100], [-1, 5], [100, -1], [INF, 1], [1, NAN]];
    }

    #[DataProvider('costuriInvalide')]
    public function testRespingeCostInvalid(float $vechi, float $nou): void
    {
        $this->expectException(InvalidArgumentException::class);
        calculeazaInflatiaCosului($vechi, $nou);
    }

    public function testPrognozaFolosesteUltimeleTreiLuni(): void
    {
        self::assertSame(1500.0, prognozeazaSoldul([900, 1200, 1500, 1800]));
    }

    public function testPrognozaCuDouaLuni(): void
    {
        $this->expectException(InvalidArgumentException::class);
        prognozeazaSoldul([900, 1200]);
    }

    public function testPrognozaRespingeSoldInfinit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        prognozeazaSoldul([100, INF, 90]);
    }

    public function testBugetulSelecteazaLunaSiCategoria(): void
    {
        $randuri = [
            ['categorie' => 'Alimente', 'data' => '2026-11-12', 'suma' => 120],
            ['categorie' => 'Alimente', 'data' => '2026-12-01', 'suma' => 50],
            ['categorie' => 'Transport', 'data' => '2026-11-12', 'suma' => 25],
        ];
        self::assertSame(380.0, calculeazaBugetulRamas(500, $randuri, '2026-11', 'Alimente'));
    }

    public function testBugetFaraCheltuieli(): void
    {
        self::assertSame(500.0, calculeazaBugetulRamas(500, [], '2026-11', 'Alimente'));
    }

    public function testObiectivBicicleta(): void
    {
        $resultat = calculeazaProgresulObiectivului(3000, 800, 200);
        self::assertSame(['economisit' => 1000.0, 'deStrans' => 2000.0], $resultat);
    }

    public function testObiectivDepasit(): void
    {
        self::assertSame(0.0, calculeazaProgresulObiectivului(500, 490, 20)['deStrans']);
    }

    public function testVenitInContulAles(): void
    {
        $sold = adaugaVenitInCont(['curent' => 1200, 'economii' => 500], ['cont' => 'curent', 'suma' => 6000]);
        self::assertSame(['curent' => 7200, 'economii' => 500], $sold);
    }

    public function testVenitCuContInexistent(): void
    {
        $this->expectException(InvalidArgumentException::class);
        adaugaVenitInCont([], ['cont' => 'curent', 'suma' => 6000]);
    }
}
