<?php

namespace Tests\Unit;

use App\Support\People;
use PHPUnit\Framework\TestCase;

/** Email format (user 2026-11-24): the same rule on every form, on the server and while typing. */
class EmailCheckTest extends TestCase
{
    public function test_real_looking_emails_only(): void
    {
        foreach (['dax@ln.test', 'jeff.yeoh@company.com', 'a@b.com.my', 'first_last+pms@sub.domain.io'] as $ok) {
            $this->assertTrue(People::isEmail($ok), $ok);
            $this->assertMatchesRegularExpression('/'.People::EMAIL_JS.'/', $ok, $ok.' (form check)');
        }
        foreach (['', 'dax', 'dax@ln', 'dax@ln.t', 'dax@localhost', 'dax@@ln.test', 'dax ln@test.com', 'dax.@ln.test', '@ln.test', 'dax@ln.'] as $bad) {
            $this->assertFalse(People::isEmail($bad), $bad);
        }
    }
}
