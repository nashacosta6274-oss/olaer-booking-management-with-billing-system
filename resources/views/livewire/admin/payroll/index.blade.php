<?php

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\PayrollService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Payroll - Olaer Spring Resort')] class extends Component
{
    public string $name = '', $position = '', $rate = '';
    public bool $minimumWage = false;
    public string $start = '', $end = '';
    public ?int $runId = null;
    public array $rows = [];

    public function addEmployee(): void
    {
        $this->validate(['name' => 'required|max:150', 'position' => 'required|max:80', 'rate' => 'required|decimal:0,2|min:1|max:99999']);
        Employee::create(['name' => $this->name, 'position' => $this->position, 'daily_rate' => $this->rate, 'minimum_wage' => $this->minimumWage]);
        $this->reset('name', 'position', 'rate', 'minimumWage');
    }

    public function toggle(int $id): void
    {
        $employee = Employee::findOrFail($id);
        $employee->update(['active' => ! $employee->active]);
    }

    public function createRun(): void
    {
        $this->validate(['start' => 'required|date', 'end' => 'required|date|after_or_equal:start']);

        if (PayrollRun::whereDate('period_start', '<=', $this->end)->whereDate('period_end', '>=', $this->start)->exists()) {
            $this->addError('start', 'This period overlaps an existing payroll.');
            return;
        }

        $run = DB::transaction(function () {
            $run = PayrollRun::create(['period_start' => $this->start, 'period_end' => $this->end]);
            foreach (Employee::where('active', true)->get() as $e) {
                $run->payslips()->create(['employee_id' => $e->id, 'daily_rate' => $e->daily_rate]);
            }
            return $run;
        });
        $this->open($run->id);
    }

    public function open(int $id): void
    {
        $this->resetValidation();
        $this->runId = $id;
        $this->rows = Payslip::where('payroll_run_id', $id)->get()->mapWithKeys(fn ($p) => [
            $p->id => $p->only('days_worked', 'overtime_hours', 'allowance', 'other_deduction'),
        ])->all();
    }

    public function save(bool $finalize = false): void
    {
        $this->validate([
            'rows.*.days_worked' => 'required|numeric|min:0|max:31',
            'rows.*.overtime_hours' => 'required|numeric|min:0|max:200',
            'rows.*.allowance' => 'required|numeric|min:0|max:999999',
            'rows.*.other_deduction' => 'required|numeric|min:0|max:999999',
        ]);

        $payroll = app(PayrollService::class);

        DB::transaction(function () use ($payroll, $finalize) {
            $run = PayrollRun::lockForUpdate()->findOrFail($this->runId);
            abort_if($run->status !== 'Draft', 403, 'Payroll is already final.');

            foreach ($run->payslips()->with('employee')->get() as $p) {
                $in = $this->rows[$p->id];
                $result = $payroll->compute((float) $p->daily_rate, (float) $in['days_worked'], (float) $in['overtime_hours'],
                    (float) $in['allowance'], (float) $in['other_deduction'], (bool) $p->employee->minimum_wage);

                if ($finalize && $result['net'] < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['rows' => "{$p->employee->name} has negative net pay."]);
                }
                $p->update([...$in, ...$result]);
            }

            if ($finalize) {
                $run->update(['status' => 'Final']);
            }
        });
    }

    public function with(): array
    {
        return [
            'employees' => Employee::orderBy('name')->get(),
            'runs' => PayrollRun::latest('period_start')->limit(12)->get(),
            'run' => $this->runId ? PayrollRun::with('payslips.employee')->find($this->runId) : null,
        ];
    }
}; ?>

<div class="space-y-6">
    <x-staff-page-header eyebrow="Administration" title="Payroll" description="Employees and semi-monthly payslips." />

    <flux:card class="space-y-4">
        <flux:heading>Employees</flux:heading>
        <form wire:submit="addEmployee" class="grid items-end gap-3 sm:grid-cols-5">
            <flux:input wire:model="name" label="Name" />
            <flux:input wire:model="position" label="Position" />
            <flux:input wire:model="rate" label="Daily rate (₱)" type="number" step="0.01" />
            <flux:checkbox wire:model="minimumWage" label="Minimum wage (no tax)" />
            <flux:button type="submit" variant="primary">Add</flux:button>
        </form>
        @foreach ($employees as $e)
            <div wire:key="emp-{{ $e->id }}" class="flex justify-between border-t pt-2 text-sm">
                <span>{{ $e->name }} · {{ $e->position }} · ₱{{ number_format($e->daily_rate, 2) }}/day</span>
                <flux:button size="sm" variant="ghost" wire:click="toggle({{ $e->id }})">{{ $e->active ? 'Deactivate' : 'Activate' }}</flux:button>
            </div>
        @endforeach
    </flux:card>

    <flux:card class="space-y-4">
        <form wire:submit="createRun" class="grid items-end gap-3 sm:grid-cols-3">
            <flux:input wire:model="start" label="Period start" type="date" />
            <flux:input wire:model="end" label="Period end" type="date" />
            <flux:button type="submit" variant="primary">Create payroll</flux:button>
        </form>
        <div class="flex flex-wrap gap-2">
            @foreach ($runs as $r)
                <flux:button size="sm" wire:click="open({{ $r->id }})">{{ $r->period_start->format('M j') }} – {{ $r->period_end->format('M j, Y') }} ({{ $r->status }})</flux:button>
            @endforeach
        </div>
    </flux:card>

    @if ($run)
        <flux:card class="space-y-4 overflow-x-auto">
            <flux:error name="rows" />
            <table class="w-full text-left text-sm">
                <thead><tr>@foreach (['Employee', 'Days', 'OT hrs', 'Allowance', 'Other ded.', 'Gross', 'SSS', 'PhilHealth', 'Pag-IBIG', 'Tax', 'Net'] as $h)<th class="p-2">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($run->payslips as $p)
                        <tr wire:key="slip-{{ $p->id }}" class="border-t">
                            <td class="p-2">{{ $p->employee->name }}</td>
                            @foreach (['days_worked', 'overtime_hours', 'allowance', 'other_deduction'] as $f)
                                <td class="p-1"><flux:input class="min-w-20" type="number" step="0.01" min="0" wire:model="rows.{{ $p->id }}.{{ $f }}" :disabled="$run->status !== 'Draft'" /></td>
                            @endforeach
                            @foreach (['gross', 'sss', 'philhealth', 'pagibig', 'tax', 'net'] as $f)
                                <td class="p-2">{{ number_format($p->$f, 2) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($run->status === 'Draft')
                <flux:button wire:click="save">Save and compute</flux:button>
                <flux:button variant="primary" wire:click="save(true)" wire:confirm="Finalize this payroll? It cannot be edited after.">Finalize</flux:button>
            @endif
        </flux:card>
    @endif
</div>
