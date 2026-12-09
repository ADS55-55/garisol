<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Employees</h1>
            <p>Every employee record. Exited employees keep their history. Agents are not employees.</p>
        </div>
        <button type="button" class="gr-btn primary" wire:click="open">New employee</button>
    </div>
    <x-inv-links :uses="['CTRL users, departments, branches']" :feeds="['Attendance', 'Leave', 'Payroll', 'Employee portal']" />

    <div class="inv-toolbar">
        <input class="gr-input" style="width:240px" wire:model.live.debounce.300ms="search" placeholder="Name, code, phone">
        <div class="inv-seg">
            @foreach (['active' => 'Active', 'notice_period' => 'Notice period', 'exited' => 'Exited', 'inactive' => 'Inactive', 'all' => 'All'] as $key => $label)
                <button type="button" class="{{ $status === $key ? 'on' : '' }}" wire:click="$set('status', '{{ $key }}')">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Code</th><th>Employee</th><th>Department</th><th>Branch</th><th>Reports to</th><th>Type</th><th>Joined</th><th>Login</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="emp-{{ $row->id }}" style="cursor:pointer" wire:click="open({{ $row->id }})">
                        <td class="gr-mono">{{ $row->employee_code }}</td>
                        <td><b>{{ $row->name }}</b><div class="gr-quiet">{{ $row->designation?->name }}</div></td>
                        <td>{{ $row->department?->name ?? '—' }}</td>
                        <td>{{ $row->branch?->name ?? '—' }}</td>
                        <td>{{ $row->manager?->name ?? '—' }}</td>
                        <td>{{ str_replace('_', ' ', $row->employment_type) }}</td>
                        <td>{{ $row->date_of_joining?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $row->user?->email ?? 'No login' }}</td>
                        <td><span class="gr-pill">{{ str_replace('_', ' ', $row->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">No employees in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($drawer)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">{{ $current?->name ?? 'New employee' }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('drawer', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="name"></div>
                    <div><label class="gr-label">Phone</label><input class="gr-input" wire:model="phone"></div>
                    <div><label class="gr-label">Email</label><input class="gr-input" wire:model="email"></div>
                    <div><label class="gr-label">Address</label><textarea class="gr-input" rows="2" wire:model="address"></textarea></div>
                    <div><label class="gr-label">Emergency name</label><input class="gr-input" wire:model="emergencyName"></div>
                    <div><label class="gr-label">Relation</label><input class="gr-input" wire:model="emergencyRelation"></div>
                    <div><label class="gr-label">Emergency phone</label><input class="gr-input" wire:model="emergencyPhone"></div>
                    <div><label class="gr-label">Department</label><select class="gr-input" wire:model="departmentId"><option value="">—</option>@foreach ($departments as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
                    <div><label class="gr-label">Designation</label><select class="gr-input" wire:model="designationId"><option value="">—</option>@foreach ($designations as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
                    <div><label class="gr-label">Branch</label><select class="gr-input" wire:model="branchId"><option value="">—</option>@foreach ($branches as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
                    <div><label class="gr-label">Reports to</label><select class="gr-input" wire:model="managerId"><option value="">—</option>@foreach ($managers as $manager)<option value="{{ $manager->id }}">{{ $manager->name }}</option>@endforeach</select></div>
                    <div><label class="gr-label">Joined</label><input type="date" class="gr-input" wire:model="joined"></div>
                    <div><label class="gr-label">Type</label><select class="gr-input" wire:model="employmentType"><option value="full_time">Full-time</option><option value="contract">Contract</option><option value="intern">Intern</option></select></div>
                    <div><label class="gr-label">Status</label><select class="gr-input" wire:model="employeeStatus"><option value="active">Active</option><option value="inactive">Inactive</option><option value="notice_period">Notice period</option><option value="exited">Exited</option></select></div>
                    @if ($canSalary)
                        <div><label class="gr-label">Bank</label><input class="gr-input" wire:model="bankName"></div>
                        <div><label class="gr-label">Account no</label><input class="gr-input" wire:model="bankAccount"></div>
                        <div><label class="gr-label">IFSC</label><input class="gr-input" wire:model="ifsc"></div>
                        <div><label class="gr-label">Salary structure</label><select class="gr-input" wire:model="structureId"><option value="">—</option>@foreach ($structures as $structure)<option value="{{ $structure->id }}">{{ $structure->name }}</option>@endforeach</select></div>
                        <div><label class="gr-label">PF</label><input type="checkbox" wire:model="pf"> Applicable</div>
                        <div><label class="gr-label">UAN</label><input class="gr-input" wire:model="uan"></div>
                        <div><label class="gr-label">PF account</label><input class="gr-input" wire:model="pfAccount"></div>
                        <div><label class="gr-label">ESI</label><input type="checkbox" wire:model="esi"> Applicable</div>
                        <div><label class="gr-label">ESI number</label><input class="gr-input" wire:model="esiNo"></div>
                    @else
                        <p class="gr-quiet">Bank, salary and statutory fields are visible to HR with salary access.</p>
                    @endif
                </div>
            </div>
            <div class="inv-drawer-foot">
                @if ($editing)
                    <button type="button" class="gr-btn danger" wire:click="startExit">Start exit</button>
                @endif
                <button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="save">Save</button>
            </div>
        </aside>
    @endif
</section>
