<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Support\DataPackage;
use App\Support\SampleWork;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Global Settings › Data tab (user 2026-12-01): export the organisation data to one JSON file, import it back
 * (check first, then import), and import the Christmas 2026 sample of a project and a campaign.
 * Same access as Global Settings (permission "settings": System Admin by default). Every export and import is in the Audit log.
 * The same work from the Terminal: php artisan pms:export / pms:import / pms:sample.
 */
class DataTransfer extends Component
{
    use WithFileUploads;

    public $file = null;

    /** Sections ticked for import (keys of DataPackage::SECTIONS). */
    public array $only = [];

    /** 'data' or 'sample': what the uploaded file is */
    #[Locked]
    public ?string $kind = null;

    #[Locked]
    public ?array $summary = null;

    #[Locked]
    public ?array $report = null;

    /** md5 of the file + ticked sections that passed the check: Import only runs on exactly what was checked. */
    #[Locked]
    public ?string $checked = null;

    #[Locked]
    public ?string $error = null;

    /** 'file' or 'bundled' */
    #[Locked]
    public string $source = 'file';

    public function exportAll()
    {
        $pkg = app(DataPackage::class)->export();
        $c = $pkg['counts'];
        AuditLog::record('Export all data', 'Data', "{$c['employees']} employees, {$c['departments']} departments, {$c['teams']} teams, {$c['access_roles']} access roles, {$c['clients']} clients, {$c['brands']} brands");
        $this->dispatch('toast', message: 'Export downloaded. It contains password hashes: keep it private.', icon: 'check');
        $name = 'pms-export-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(fn () => print (json_encode($pkg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), $name, ['Content-Type' => 'application/json']);
    }

    private function json(): ?string
    {
        if ($this->source === 'bundled') {
            return (string) file_get_contents(SampleWork::bundled());
        }

        return $this->file ? (string) $this->file->get() : null;
    }

    private function resetResult(): void
    {
        $this->report = null;
        $this->checked = null;
        $this->error = null;
    }

    /** A file was chosen: read what it is and what is in it. */
    public function updatedFile(): void
    {
        $this->resetResult();
        $this->summary = null;
        $this->kind = null;
        $this->source = 'file';
        $this->validate(['file' => 'required|file|max:20480']);   // 20 MB
        $json = $this->json();
        $head = json_decode((string) $json, true);
        if (($head['format'] ?? null) === SampleWork::FORMAT) {
            $this->kind = 'sample';
            $this->summary = ['title' => $head['title'] ?? 'Sample', 'projects' => array_column($head['projects'] ?? [], 'name'), 'campaigns' => array_column($head['campaigns'] ?? [], 'name')];

            return;
        }
        [$pkg, $err] = DataPackage::read((string) $json);
        if ($err) {
            $this->error = $err;

            return;
        }
        $this->kind = 'data';
        $this->only = array_keys(array_intersect_key(DataPackage::SECTIONS, $pkg['sections']));
        $this->summary = ['exported_at' => $pkg['exported_at'] ?? null, 'url' => $pkg['app']['url'] ?? null, 'counts' => $pkg['counts'] ?? [], 'sections' => $this->only];
    }

    public function useBundledSample(): void
    {
        $this->resetResult();
        $this->file = null;
        $this->source = 'bundled';
        $this->kind = 'sample';
        [$s] = SampleWork::read((string) file_get_contents(SampleWork::bundled()));
        $this->summary = ['title' => $s['title'], 'projects' => array_column($s['projects'], 'name'), 'campaigns' => array_column($s['campaigns'], 'name')];
    }

    public function updatedOnly(): void
    {
        $this->only = array_values(array_intersect(array_keys(DataPackage::SECTIONS), $this->only));
        $this->report = null;
        $this->checked = null;
    }

    private function key(): string
    {
        return md5(($this->json() ?? '').'|'.implode(',', $this->only).'|'.$this->kind);
    }

    public function check(): void
    {
        $this->resetResult();
        $json = $this->json();
        if ($json === null || ! $this->kind) {
            return;
        }
        if ($this->kind === 'sample') {
            [$s, $err] = SampleWork::read($json);
            $this->report = $err ? ['counts' => [], 'errors' => [$err]] : app(SampleWork::class)->check($s);
        } else {
            if (! $this->only) {
                $this->error = 'Tick at least one part to import.';

                return;
            }
            [$pkg, $err] = DataPackage::read($json);
            $this->report = $err ? ['counts' => [], 'errors' => [$err]] : app(DataPackage::class)->check($pkg, $this->only);
        }
        $this->checked = $this->report['errors'] ? null : $this->key();
    }

    public function import(): void
    {
        if (! $this->checked || $this->checked !== $this->key()) {
            $this->error = 'Press Check first (the file or the ticked parts changed).';

            return;
        }
        $json = (string) $this->json();
        if ($this->kind === 'sample') {
            [$s] = SampleWork::read($json);
            $r = app(SampleWork::class)->import($s);
            if ($r['saved']) {
                AuditLog::record('Sample imported', 'Sample data', 'Projects: '.implode(', ', $this->summary['projects']).'; Campaigns: '.implode(', ', $this->summary['campaigns']));
            }
        } else {
            [$pkg] = DataPackage::read($json);
            $r = app(DataPackage::class)->import($pkg, $this->only);
            if ($r['saved']) {
                AuditLog::record('Data imported', 'Data', collect($r['counts'])->map(fn ($c, $k) => DataPackage::SECTIONS[$k].": {$c['add']} added, {$c['update']} updated")->implode('; '));
            }
        }
        $this->report = $r;
        $this->checked = null;
        $this->dispatch('toast', message: $r['saved'] ? 'Imported. Reload other pages to see it.' : 'Nothing was imported: see the errors.', icon: $r['saved'] ? 'check' : 'circle-alert');
    }

    public function clear(): void
    {
        $this->resetResult();
        $this->reset('file', 'only', 'kind', 'summary', 'source');
    }

    public function render()
    {
        return view('livewire.data-transfer');   // shown inside Global Settings › Data (/global-settings/data)
    }
}
