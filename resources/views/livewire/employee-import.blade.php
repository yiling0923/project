{{--
    People › Employees › Import CSV — same markup and classes as the mock (js/import.js importEmployees / validateEmpCsv / impTempList).
    The box starts with the header row only (no sample people), see EmployeeImport.
--}}
@php
    use App\Livewire\EmployeeImport;
    $P = $preview;
    $okCount = $P ? $P['new'] + $P['up'] : 0;
@endphp
<div>
    @if ($open && ! $temps)
        <div class="overlay" id="overlay" wire:key="ov-import" x-data="{ stale: false }" x-on:mousedown.self="$wire.close()" x-on:keydown.escape.window="$wire.close()">
            <div class="modal xl imp" role="dialog" aria-modal="true" aria-labelledby="imp-title">
                <div class="modal-h"><span class="modal-ico"><x-ic name="file-spreadsheet" /></span><h3 id="imp-title">Import employees (CSV)</h3><x-ib icon="x" tip="Close" wire:click="close" /></div>
                <div class="np-body">
                    <div class="imp-top"><div class="small">Standard format: <b>{{ count(EmployeeImport::COLS) }} columns</b>, UTF-8, first row is the header. Rows are matched to existing staff by <b>employee_no</b>. Matches are updated, others are created.</div>
                        <div class="wc" style="margin-top:0">
                            <button type="button" class="btn sec" x-on:click="stale = false" wire:click="blank" data-tip="Download a .csv with only the header row"><x-ic name="download" />Blank template</button>
                            <label class="btn sec"><x-ic name="upload" />Upload .csv<input type="file" accept=".csv,text/csv" class="sr-only"
                                x-on:change="const f = $event.target.files[0]; $event.target.value = ''; if (! f) return;
                                    if (f.size > {{ EmployeeImport::MAX_CHARS }}) { toast('This file is too big. Import at most {{ number_format(EmployeeImport::MAX_ROWS) }} rows at a time.', 'circle-alert'); return; }
                                    const r = new FileReader(); r.onload = () => { stale = false; $wire.set('csv', String(r.result)).then(() => toast(f.name + ' loaded', 'file')); }; r.readAsText(f);"></label>
                        </div>
                    </div>
                    <details class="imp-ref"><summary><x-ic name="list" />Column reference</summary>
                        <div class="scroll"><table class="tbl mini"><thead><tr><th>Column</th><th>Rule</th></tr></thead><tbody>
                            @foreach (EmployeeImport::rules() as [$c, $rule])<tr><td class="mono">{{ $c }}</td><td>{{ $rule }}</td></tr>@endforeach
                        </tbody></table></div>
                    </details>
                    <div><label for="csv-in">CSV data (paste here, or upload a .csv file)</label>
                        <textarea id="csv-in" class="input mono csv-ta" rows="7" spellcheck="false" wire:model="csv" x-on:input="stale = true"></textarea></div>

                    <div id="csv-prev" x-show="! stale">
                        @if ($fileErr)
                            <div class="alert warn"><x-ic name="circle-alert" /><div>{{ $fileErr }}</div></div>
                        @elseif ($P)
                            <div class="wc" style="margin-top:0"><span class="chip c-green"><x-ic name="user-plus" />{{ $P['new'] }} new</span><span class="chip c-sky"><x-ic name="refresh-cw" />{{ $P['up'] }} update</span><span class="chip {{ $P['bad'] ? 'c-red' : 'c-gray' }}"><x-ic name="circle-alert" />{{ $P['bad'] }} with errors</span></div>
                            <div class="scroll"><table class="tbl mini imp-t"><thead><tr><th>Action</th><th>Employee no.</th><th>Name</th><th>Designation</th><th>Department</th><th>Notes</th></tr></thead><tbody>
                                @foreach ($P['rows'] as $r)
                                    <tr class="{{ $r['err'] ? 'row-err' : '' }}">
                                        <td><span class="chip sm {{ ['Skip' => 'c-red', 'Update' => 'c-sky', 'Create' => 'c-green'][$r['act']] }}">{{ $r['act'] }}</span></td>
                                        <td class="mono">{{ $r['no'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['lv'] }}</td><td>{{ $r['dept'] }}</td>
                                        <td class="xs">@if ($r['err'])<span class="red">{{ implode(' · ', $r['err']) }}</span>@elseif ($r['act'] === 'Update'){!! $r['diff'] ? 'Changes: '.e(implode(', ', $r['diff'])) : '<span class="muted">No changes</span>' !!}@else Username <b>{{ $r['username'] }}</b> · gets a temporary password @endif</td>
                                    </tr>
                                @endforeach
                            </tbody></table></div>
                            @if ($P['deptErr'])<p class="xs muted">Unknown department? Departments come from the Organization Chart. Fix the name and validate again.</p>@endif
                        @endif
                    </div>
                </div>
                <div class="modal-f">
                    <button type="button" class="btn sec" wire:click="close"><x-ic name="x" />Cancel</button>
                    <button type="button" class="btn sec" x-on:click="stale = false" wire:click="validateCsv" wire:loading.attr="disabled"><x-ic name="scan-search" />Validate</button>
                    <button type="button" class="btn" wire:click="import" wire:loading.attr="disabled" @disabled(! $checked || ! $okCount) x-bind:disabled="stale || {{ $checked && $okCount ? 'false' : 'true' }}"><x-ic name="upload" />Import{{ $checked && $okCount ? ' '.$okCount.' '.($okCount === 1 ? 'row' : 'rows') : '' }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- mock impTempList: new people's usernames and temporary passwords, shown once; no closing by clicking outside --}}
    @if ($temps)
        @php $n = count($temps); @endphp
        <div class="overlay" id="overlay" wire:key="ov-import-temps">
            <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="imp-t-title" x-data>
                <div class="modal-h"><span class="modal-ico"><x-ic name="key-round" /></span><div style="flex:1;min-width:0"><h3 id="imp-t-title" style="padding-top:0">{{ $n }} new {{ $n === 1 ? 'person' : 'people' }} can sign in</h3><div class="small muted">Share each password privately. They are shown only once, and everyone must choose their own at the first sign-in.</div></div></div>
                <div class="scroll"><table class="tbl mini"><thead><tr><th>Name</th><th>Username</th><th>Temporary password</th></tr></thead><tbody>
                    @foreach ($temps as [$name, $username, $pw])<tr><td>{{ $name }}</td><td><b>{{ $username }}</b></td><td class="mono tpw">{{ $pw }}</td></tr>@endforeach
                </tbody></table></div>
                <textarea id="imp-pw" class="sr-only" aria-hidden="true" tabindex="-1" readonly>{{ collect($temps)->map(fn ($t) => implode("\t", $t))->implode("\n") }}</textarea>
                <x-temp-password-foot copy="imp-pw" close="close" :many="true" reset="Employees" />
            </div>
        </div>
    @endif
</div>
