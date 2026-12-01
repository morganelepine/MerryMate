<?php

namespace Tests\Unit;

use App\Services\SecretSantaDrawer;
use DomainException;
use PHPUnit\Framework\TestCase;

class SecretSantaDrawerTest extends TestCase
{
    private const RUNS = 200;

    public function test_everyone_gives_and_receives_exactly_once_and_never_to_themselves(): void
    {
        $ids = range(1, 7);

        for ($run = 0; $run < self::RUNS; $run++) {
            $assignment = (new SecretSantaDrawer)->assign($ids);

            $this->assertEqualsCanonicalizing($ids, array_keys($assignment));
            $this->assertEqualsCanonicalizing($ids, array_values($assignment));
            foreach ($assignment as $giver => $receiver) {
                $this->assertNotSame($giver, $receiver);
            }
        }
    }

    public function test_exclusions_are_respected_one_way_only(): void
    {
        $excluded = [1 => [2 => true, 3 => true]];
        $twoDrewOne = false;

        for ($run = 0; $run < self::RUNS; $run++) {
            $assignment = (new SecretSantaDrawer)->assign([1, 2, 3, 4], $excluded);

            $this->assertSame(4, $assignment[1]);
            $twoDrewOne = $twoDrewOne || $assignment[2] === 1;
        }

        // The reverse of an exclusion stays possible.
        $this->assertTrue($twoDrewOne);
    }

    public function test_the_draw_is_random(): void
    {
        $outcomes = [];
        for ($run = 0; $run < self::RUNS; $run++) {
            $outcomes[json_encode((new SecretSantaDrawer)->assign([1, 2, 3, 4, 5]))] = true;
        }

        $this->assertGreaterThan(10, count($outcomes));
    }

    public function test_impossible_exclusions_are_reported(): void
    {
        $this->expectException(DomainException::class);

        // Nobody may draw 3.
        (new SecretSantaDrawer)->assign([1, 2, 3], [1 => [3 => true], 2 => [3 => true]]);
    }
}
