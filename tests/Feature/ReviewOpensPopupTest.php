<?php

namespace Tests\Feature;

use App\Support\LiveSync;
use Tests\TestCase;

/** A review or an extension request opens its popup straight away, not View task (user 2026-11-25). */
class ReviewOpensPopupTest extends TestCase
{
    public function test_titles_map_to_the_popup_to_open(): void
    {
        $this->assertSame('accept', LiveSync::actFor('Ready for your review: Design'));
        $this->assertSame('accept', LiveSync::actFor('Review: Design'));
        $this->assertSame('accept', LiveSync::actFor('Gary · Submitted for review: Design'));
        $this->assertSame('extDecide', LiveSync::actFor('Extension asked: Design'));
        $this->assertSame('extDecide', LiveSync::actFor('Gary · Extension requested: Design'));
        $this->assertSame('', LiveSync::actFor('Your work was accepted: Design'));
        $this->assertSame('', LiveSync::actFor('Flagged: Design'));
    }
}
