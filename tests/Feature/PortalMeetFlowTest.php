<?php

namespace Tests\Feature;

use App\Enums\VisitOutcome;
use App\Livewire\Crm\OnboardingWizard;
use App\Livewire\Portal\PortalMeetNewPage;
use App\Livewire\Portal\PortalMeetVisitPage;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalMeetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_meet_new_flow_advances_from_step_one_to_step_three_when_interested(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'agent@garrisol.in')->firstOrFail();
        $source = LeadSource::query()->active()->firstOrFail();

        Livewire::actingAs($user)
            ->test(PortalMeetNewPage::class)
            ->set('company_name', 'Flow Check Mills')
            ->set('contact_name', 'Suresh')
            ->set('city', 'Salem')
            ->set('products_text', 'Softener')
            ->set('lead_source_id', (string) $source->id)
            ->call('createLead');

        $lead = Lead::query()->where('company_name', 'Flow Check Mills')->latest('id')->first();
        $this->assertNotNull($lead);

        Livewire::actingAs($user)
            ->test(PortalMeetVisitPage::class, ['lead' => $lead])
            ->assertSee('Step 2 of 3')
            ->assertSee('Give sample')
            ->set('customer_response', 'Ready to open an account')
            ->call('selectOutcome', VisitOutcome::INTERESTED->value)
            ->call('save')
            ->assertRedirect(route('portal.onboarding', $lead));

        $this->assertTrue(Visit::query()->where('lead_id', $lead->id)->exists());

        Livewire::actingAs($user)
            ->test(OnboardingWizard::class, ['lead' => $lead->id])
            ->assertSet('portalMode', true)
            ->assertSet('form.name', 'Flow Check Mills')
            ->assertSee('Step 3 of 3');
    }

    public function test_return_visit_shows_that_a_sample_was_already_given(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'agent@garrisol.in')->firstOrFail();
        $lead = Lead::withoutEvents(fn () => Lead::create([
            'company_name' => 'Return Visit Mills',
            'contact_name' => 'Kumar',
            'phone' => '9000000199',
            'city' => 'Tiruppur',
            'met_by_id' => $user->id,
            'status' => \App\Enums\LeadStatus::OPEN,
            'sample_given_at' => now()->subDays(4),
        ]));

        Visit::withoutEvents(fn () => Visit::create([
            'by_id' => $user->id,
            'lead_id' => $lead->id,
            'visit_type' => \App\Enums\VisitType::NEW,
            'visit_date' => now()->subDays(4),
            'customer_response' => 'Took a sample last time.',
            'outcome' => VisitOutcome::NEGOTIATING,
        ]));

        Livewire::actingAs($user)
            ->test(PortalMeetVisitPage::class, ['lead' => $lead])
            ->assertSee('Sample already given')
            ->assertSee('another meeting')
            ->assertSee('Return visit')
            ->assertDontSee('First prospect');
    }
}
