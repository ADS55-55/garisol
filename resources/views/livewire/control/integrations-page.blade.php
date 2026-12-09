<section class="gr-content">
    <h1 class="gr-heading">Integrations</h1>
    <p class="gr-subheading">External services. Credentials are stored encrypted.</p>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:18px">
        @foreach ([
            'email' => ['Email', 'Brevo, Mailgun, Amazon SES, or SMTP.'],
            'whatsapp' => ['WhatsApp Business', 'Test logs the payload until a provider account exists.'],
            'sms' => ['SMS', 'Test logs the payload until a provider account exists.'],
            'tally' => ['Tally', 'Ledger names only. The export is built with Accounts.'],
        ] as $key => [$title, $copy])
            <div class="gr-card" style="padding:20px">
                <div class="gr-between">
                    <div>
                        <strong>{{ $title }}</strong>
                        <div class="gr-quiet" style="font-size:12px">{{ $copy }}</div>
                    </div>
                    <span class="gr-pill">{{ str_replace('_', ' ', $forms[$key]['status'] ?? 'not_connected') }}</span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px">
                    @if ($key === 'email')
                        <div><label class="gr-label">Provider</label><select class="gr-input" wire:model="forms.email.provider"><option value="brevo">Brevo</option><option value="mailgun">Mailgun</option><option value="ses">Amazon SES</option><option value="smtp">SMTP</option></select></div>
                        <div><label class="gr-label">API key</label><input class="gr-input" type="password" wire:model="forms.email.api_key"></div>
                        <div><label class="gr-label">From name</label><input class="gr-input" wire:model="forms.email.from_name"></div>
                        <div><label class="gr-label">From email</label><input class="gr-input" wire:model="forms.email.from_email"></div>
                    @elseif ($key === 'whatsapp')
                        <div><label class="gr-label">Provider</label><select class="gr-input" wire:model="forms.whatsapp.provider"><option value="meta">Meta Cloud API</option><option value="gupshup">Gupshup</option><option value="interakt">Interakt</option></select></div>
                        <div><label class="gr-label">Phone number ID</label><input class="gr-input" wire:model="forms.whatsapp.phone_number_id"></div>
                        <div><label class="gr-label">Access token</label><input class="gr-input" type="password" wire:model="forms.whatsapp.access_token"></div>
                        <div><label class="gr-label">Business account ID</label><input class="gr-input" wire:model="forms.whatsapp.business_account_id"></div>
                    @elseif ($key === 'sms')
                        <div><label class="gr-label">Provider</label><select class="gr-input" wire:model="forms.sms.provider"><option value="msg91">MSG91</option><option value="twilio">Twilio</option><option value="textlocal">Textlocal</option></select></div>
                        <div><label class="gr-label">API key</label><input class="gr-input" type="password" wire:model="forms.sms.api_key"></div>
                        <div><label class="gr-label">Sender ID</label><input class="gr-input" wire:model="forms.sms.sender_id"></div>
                        <div><label class="gr-label">DLT entity ID</label><input class="gr-input" wire:model="forms.sms.dlt_entity_id"></div>
                    @else
                        <div><label class="gr-label">Company name in Tally</label><input class="gr-input" wire:model="forms.tally.company_name"></div>
                        <div><label class="gr-label">Sales ledger</label><input class="gr-input" wire:model="forms.tally.sales_ledger"></div>
                        <div style="grid-column:1 / -1"><label class="gr-label">CGST / SGST / IGST ledgers</label><input class="gr-input" wire:model="forms.tally.tax_ledgers"></div>
                    @endif
                </div>
                @if (!empty($forms[$key]['last_error']))
                    <div class="gr-error" style="margin-top:8px">{{ $forms[$key]['last_error'] }}</div>
                @endif
                <div class="gr-row" style="margin-top:14px">
                    @if ($key !== 'tally')
                        <button type="button" class="gr-btn" wire:click="sendTest('{{ $key }}')">Send test</button>
                    @endif
                    <button type="button" class="gr-btn primary" wire:click="save('{{ $key }}')">Save</button>
                </div>
            </div>
        @endforeach
    </div>
</section>
