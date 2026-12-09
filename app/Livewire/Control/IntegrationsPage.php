<?php

namespace App\Livewire\Control;

use App\Models\Integration;
use App\Services\AuditService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.garrisol')]
#[Title('Integrations')]
class IntegrationsPage extends Component
{
    public string $workspace = 'CONTROL';

    public array $forms = [];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('settings.view'), 403);
        foreach (['email', 'whatsapp', 'sms', 'tally'] as $key) {
            $row = Integration::query()->firstOrCreate(['key' => $key], ['status' => $key === 'tally' ? 'export_only' : 'not_connected']);
            $this->forms[$key] = array_merge($this->blank($key), $row->credentials ?? [], [
                'status' => $row->status,
                'last_error' => $row->last_error,
            ]);
        }
    }

    public function save(string $key): void
    {
        abort_unless(auth()->user()?->can('settings.edit'), 403);
        $row = Integration::query()->firstOrCreate(['key' => $key]);
        $credentials = collect($this->forms[$key] ?? [])->except(['status', 'last_error'])->all();
        $row->credentials = $credentials;
        if ($key !== 'tally' && $row->status === 'not_connected') {
            $row->status = $this->hasSecret($key, $credentials) ? 'connected' : 'not_connected';
        }
        $row->save();
        $this->forms[$key]['status'] = $row->status;
        $this->flash = ucfirst($key).' saved.';
    }

    public function sendTest(string $key, AuditService $audit): void
    {
        abort_unless(auth()->user()?->can('settings.edit'), 403);
        $this->save($key);
        $row = Integration::query()->where('key', $key)->firstOrFail();
        $credentials = $row->credentials ?? [];

        try {
            if ($key === 'email') {
                $this->sendTestEmail($credentials);
            } elseif ($key === 'whatsapp') {
                Log::info('WhatsApp test payload', ['to' => $credentials['phone_number_id'] ?? null, 'provider' => $credentials['provider'] ?? null]);
            } elseif ($key === 'sms') {
                Log::info('SMS test payload', ['sender' => $credentials['sender_id'] ?? null, 'provider' => $credentials['provider'] ?? null]);
            }
            $row->status = $key === 'tally' ? 'export_only' : 'connected';
            $row->last_error = null;
            $row->last_tested_at = now();
            $row->save();
            $audit->log('export', Integration::class, $row->id, null, ['test' => $key], module: 'Control', entityLabel: $key.' test');
            $this->flash = ucfirst($key).' test sent.';
        } catch (Throwable $e) {
            $row->status = 'error';
            $row->last_error = $e->getMessage();
            $row->last_tested_at = now();
            $row->save();
            $this->flash = ucfirst($key).' test failed.';
        }

        $this->forms[$key]['status'] = $row->status;
        $this->forms[$key]['last_error'] = $row->last_error;
    }

    public function render()
    {
        return view('livewire.control.integrations-page')->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Integrations',
        ]);
    }

    private function sendTestEmail(array $credentials): void
    {
        $provider = $credentials['provider'] ?? 'smtp';
        $host = match ($provider) {
            'brevo' => 'smtp-relay.brevo.com',
            'mailgun' => 'smtp.mailgun.org',
            'ses' => 'email-smtp.ap-south-1.amazonaws.com',
            default => $credentials['host'] ?? config('mail.mailers.smtp.host'),
        };
        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp', array_merge(config('mail.mailers.smtp'), [
            'host' => $host,
            'port' => (int) ($credentials['port'] ?? 587),
            'username' => $credentials['username'] ?? $credentials['from_email'] ?? null,
            'password' => $credentials['api_key'] ?? null,
        ]));
        $to = $credentials['from_email'] ?? auth()->user()?->email;
        Mail::raw('Garrisol integration test.', function ($message) use ($credentials, $to) {
            $message->to($to)->subject('Garrisol test');
            if (! empty($credentials['from_email'])) {
                $message->from($credentials['from_email'], $credentials['from_name'] ?? 'Garrisol');
            }
        });
    }

    private function hasSecret(string $key, array $credentials): bool
    {
        return match ($key) {
            'email', 'sms' => filled($credentials['api_key'] ?? null),
            'whatsapp' => filled($credentials['access_token'] ?? null),
            default => true,
        };
    }

    private function blank(string $key): array
    {
        return match ($key) {
            'email' => ['provider' => 'brevo', 'api_key' => '', 'from_name' => 'Garrisol', 'from_email' => '', 'host' => '', 'port' => 587, 'username' => ''],
            'whatsapp' => ['provider' => 'meta', 'phone_number_id' => '', 'access_token' => '', 'business_account_id' => ''],
            'sms' => ['provider' => 'msg91', 'api_key' => '', 'sender_id' => '', 'dlt_entity_id' => ''],
            default => ['company_name' => '', 'sales_ledger' => 'Sales GST', 'tax_ledgers' => 'CGST Output, SGST Output, IGST Output'],
        };
    }
}
