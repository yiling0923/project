<?php

namespace App\Livewire;

use App\Models\Campaign;
use App\Models\WorkLink;

/**
 * "Staging and live links" card (mock linksCard / linkPopup / removeLink), for projects and campaigns.
 * Who: PM, PIC, or "Edit project links" in Access Roles. When: staging once planning started (campaign: any time);
 * live at "Launch and close" (campaign: once a brand task is live) or when completed.
 */
class WorkLinks extends WorkCard
{
    public const KINDS = ['staging' => ['Staging site', 'flask-conical', 'staging'], 'live' => ['Live site', 'globe', 'live']];

    public function canChange(): bool
    {
        return $this->access->canLinks($this->work) && ! $this->work->isShelved();
    }

    public function isOpen(string $k): bool
    {
        $x = $this->work;
        if ($x->status === 'completed') {
            return true;
        }

        return $k === 'staging'
            ? ($x instanceof Campaign || $x->stage >= 3)
            : ($x instanceof Campaign ? $x->rollouts->contains('stage', 'Live') : $x->barIndex() >= 5);
    }

    public function hint(string $k): string
    {
        return $k === 'staging' ? 'The staging link can be added once planning has started.'
            : ($this->work instanceof Campaign ? 'The live link can be added once a brand task is live.' : 'The live link can be added when the project reaches Launch and close.');
    }

    public function openLink(string $k): void
    {
        if (isset(self::KINDS[$k]) && $this->canChange() && ($this->isOpen($k) || $this->work->link($k))) {
            $this->modal = 'link-'.$k;
            $this->f = ['url' => $this->work->link($k)?->url ?? ''];
            $this->err = null;
        }
    }

    public function saveLink(): void
    {
        $k = str_replace('link-', '', (string) $this->modal);
        if (! isset(self::KINDS[$k]) || ! $this->canChange() || ! ($this->isOpen($k) || $this->work->link($k))) {   // 2026-11-25
            $this->closeModal();

            return;
        }
        $url = trim((string) ($this->f['url'] ?? ''));
        $was = $this->work->link($k);
        $this->err = match (true) {
            ! preg_match('#^https?://\S+\.\S+$#i', $url) || mb_strlen($url) > 1000 => 'Enter a full link that starts with https:// (for example https://staging.example.com).',
            $was && $was->url === $url => 'Nothing was changed.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        WorkLink::updateOrCreate([$this->type.'_id' => $this->wid, 'kind' => $k], ['url' => $url, 'added_by' => $this->me->id, 'added_on' => today()]);
        $this->record($was ? 'Link changed' : 'Link added', self::KINDS[$k][0].': '.$url);
        $this->done(self::KINDS[$k][0].' link saved');
    }

    public function askRemove(string $k): void
    {
        if (isset(self::KINDS[$k]) && $this->canChange() && $this->work->link($k)) {
            $this->modal = 'rm-'.$k;
        }
    }

    public function removeLink(): void
    {
        $k = str_replace('rm-', '', (string) $this->modal);
        $l = isset(self::KINDS[$k]) ? $this->work->link($k) : null;
        if (! $l || ! $this->canChange()) {
            $this->closeModal();

            return;
        }
        $l->delete();
        $this->record('Link removed', self::KINDS[$k][0].': '.$l->url);
        $this->done('Link removed');
    }

    public function render()
    {
        return view('livewire.work-links');
    }
}
