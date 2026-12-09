<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Sign-in pages lockdown (user 2026-11-26): no right-click, no copy / cut / drag out of the password field (paste is allowed, the eye stays), no refresh keys. */
class LoginLockdownTest extends TestCase
{
    public function test_both_sign_in_pages_are_locked_down(): void
    {
        foreach (['/login', '/client/login'] as $url) {
            $h = $this->get($url)->assertOk();
            $h->assertSee('oncontextmenu="return false"', false);   // no right-click menu on the form
            foreach (['oncopy', 'oncut', 'ondragstart'] as $a) {
                $h->assertSee($a.'="return false"', false);          // on the password field
            }
            $h->assertDontSee('onpaste', false);                    // paste is allowed (password managers, the PIN sent by WhatsApp)
            $h->assertSee('togglePw', false);                       // the show-password eye stays
            $h->assertSee("e.key === 'F5'", false)->assertSee('beforeunload', false)->assertSee('lockAll(true)', false);
        }
    }
}
