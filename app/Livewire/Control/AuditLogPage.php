<?php

namespace App\Livewire\Control;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Audit Log')]
class AuditLogPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $workspace = 'CONTROL';

    public string $auditUser = '';

    public string $module = '';

    public string $entity = '';

    public string $auditFrom = '';

    public string $auditTo = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AuditLog::class);
    }

    public function export(AuditService $audit): StreamedResponse
    {
        $this->authorize('viewAny', AuditLog::class);
        $rows = [];
        $this->query()->orderByDesc('created_at')->limit(5000)->get()->each(function (AuditLog $log) use (&$rows) {
            $before = $log->before ?? [];
            $after = $log->after ?? [];
            $key = array_key_first($after) ?? array_key_first($before);
            $rows[] = [
                $log->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i:s'),
                $log->user?->name ?? 'System',
                $log->action,
                $log->module,
                $log->entity_label ?: class_basename((string) $log->entity_type),
                $key ? $key.': '.json_encode($before[$key] ?? null).' → '.json_encode($after[$key] ?? null) : '',
                $log->ip,
            ];
        });

        $audit->log('export', AuditLog::class, null, null, ['rows' => count($rows)], module: 'Control', entityLabel: 'Audit export');

        $binary = SimpleXlsx::binary(['When', 'User', 'Action', 'Module', 'Entity', 'Change', 'IP'], $rows);

        return response()->streamDownload(function () use ($binary) {
            echo $binary;
        }, 'audit-log.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render()
    {
        return view('livewire.control.audit-log-page', [
            'logs' => $this->query()->latest('created_at')->paginate(25),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'modules' => AuditLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Audit Log',
        ]);
    }

    private function query()
    {
        return AuditLog::query()
            ->with('user')
            ->when($this->auditUser !== '', fn ($q) => $q->where('user_id', $this->auditUser))
            ->when($this->module !== '', fn ($q) => $q->where('module', $this->module))
            ->when($this->entity !== '', function ($q) {
                $term = '%'.$this->entity.'%';
                $q->where(fn ($inner) => $inner->where('entity_label', 'like', $term)->orWhere('entity_type', 'like', $term));
            })
            ->when($this->auditFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->auditFrom))
            ->when($this->auditTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->auditTo));
    }
}
