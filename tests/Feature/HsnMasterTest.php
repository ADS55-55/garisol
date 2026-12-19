<?php

namespace Tests\Feature;

use App\Livewire\Control\Masters\HsnCodesPanel;
use App\Models\HsnCode;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HsnMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_hsn_master_sits_under_accounts_and_stores_both_gst_rates(): void
    {
        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('control.masters'))
            ->assertOk()
            ->assertSee('Accounts')
            ->assertSee('HSN codes')
            ->assertSee('CGST and SGST for the same state. IGST for other states.');

        $this->actingAs($admin)
            ->get(route('control.masters.show', 'hsn'))
            ->assertOk()
            ->assertSee('HSN codes')
            ->assertSee('No HSN codes yet.');

        Livewire::actingAs($admin)
            ->test(HsnCodesPanel::class)
            ->call('openCreate')
            ->set('code', '2710 1290')
            ->set('cgstPct', '4.5')
            ->assertSet('sgstPct', '4.5')
            ->assertSet('intraGstPct', '9')
            ->assertSet('interGstPct', '9')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('27101290')
            ->assertSee('4.5%')
            ->assertSee('9%');

        $hsn = HsnCode::query()->where('code', '27101290')->firstOrFail();
        $this->assertSame('4.50', $hsn->cgst_pct);
        $this->assertSame('4.50', $hsn->sgst_pct);
        $this->assertSame('9.00', $hsn->intra_gst_pct);
        $this->assertSame('9.00', $hsn->inter_gst_pct);

        Livewire::actingAs($admin)
            ->test(HsnCodesPanel::class)
            ->call('openCreate')
            ->set('intraGstPct', '18')
            ->assertSet('cgstPct', '9')
            ->assertSet('sgstPct', '9')
            ->assertSet('interGstPct', '18');

        Livewire::actingAs($admin)
            ->test(HsnCodesPanel::class)
            ->call('openEdit', $hsn->id)
            ->set('interGstPct', '12')
            ->assertSet('cgstPct', '6')
            ->assertSet('sgstPct', '6')
            ->assertSet('intraGstPct', '12')
            ->call('save')
            ->assertHasNoErrors();

        $hsn->refresh();
        $this->assertSame('6.00', $hsn->cgst_pct);
        $this->assertSame('6.00', $hsn->sgst_pct);
        $this->assertSame('12.00', $hsn->intra_gst_pct);
        $this->assertSame('12.00', $hsn->inter_gst_pct);

        Livewire::actingAs($admin)
            ->test(HsnCodesPanel::class)
            ->call('openCreate')
            ->set('code', '27101290')
            ->set('sgstPct', '2.5')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);

        Livewire::actingAs($admin)
            ->test(HsnCodesPanel::class)
            ->call('delete', $hsn->id);

        $this->assertSoftDeleted('hsn_codes', ['id' => $hsn->id]);
    }
}
