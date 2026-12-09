<?php

namespace Tests\Unit;

use App\Support\People;
use PHPUnit\Framework\TestCase;

/** Full name: every word starts with a capital, nothing else changes (user 2026-11-24). */
class TitleNameTest extends TestCase
{
    public function test_every_word_gets_a_capital(): void
    {
        $this->assertSame('Low Chon Wai', People::titleName('low chon wai'));
        $this->assertSame('Low Chon Wai', People::titleName('  low   chon wai '));
        $this->assertSame('KY', People::titleName('KY'));                       // initials stay
        $this->assertSame('Kai Seng (KS)', People::titleName('kai seng (KS)'));
        $this->assertSame('Mary-Ann O\'Neil', People::titleName("mary-ann o'neil"));
        $this->assertSame('McDonald', People::titleName('mcDonald'));          // only the first letter changes
    }
}
