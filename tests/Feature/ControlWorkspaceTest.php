<?php

namespace Tests\Feature;

use App\Enums\HazardClass;
use App\Enums\UserType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ChemicalGroup;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\Document;
use App\Models\Integration;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\Supplier;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Services\GradeService;
use App\Services\ProductService;
use App\Services\Settings;
use Database\Seeders\ControlWorkspaceSeeder;
use Database\Seeders\NumberSeriesSeeder;
use Database\Seeders\PaymentTermSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ControlWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            NumberSeriesSeeder::class,
            PaymentTermSeeder::class,
            ControlWorkspaceSeeder::class,
        ]);
    }

    public function test_control_pages_and_masters_round_trip(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('control.masters'))
            ->assertOk()
            ->assertSee('Chemical Groups')
            ->assertSee('Customer Grading');

        $this->actingAs($admin)->get(route('control.audit'))->assertOk();
        $this->actingAs($admin)->get(route('control.settings'))->assertOk()->assertSee('Visit report deadline');
        $this->actingAs($admin)->get(route('control.integrations'))->assertOk()->assertSee('WhatsApp');
        $this->actingAs($admin)->get('/masters')->assertRedirect('/control/masters');
        $this->actingAs($admin)->get('/users')->assertRedirect('/control/users');

        $this->assertSame(3, ChemicalGroup::count());
        $this->assertTrue(PaymentTerm::where('label', 'Net 30')->where('is_default', true)->exists());
        $drum = UnitOfMeasure::where('code', 'DRUM')->firstOrFail();
        $this->assertEquals(200, (float) $drum->base_factor);
        $this->assertSame('LTR', $drum->baseUnit->code);

        $category = Category::create([
            'name' => 'Auxiliaries',
            'code_prefix' => 'AUX',
            'is_active' => true,
        ]);
        $code = app(ProductService::class)->suggestItemCode($category->id);
        $this->assertSame('AUX-0001', $code);

        $product = app(ProductService::class)->save([
            'item_code' => $code,
            'name' => 'Softener',
            'category_id' => $category->id,
            'hsn_code' => '3809',
            'gst_rate_pct' => 18,
            'uom' => 'KG',
            'standard_price' => 180,
            'floor_price' => 160,
            'landed_cost' => 140,
            'hazard_class' => HazardClass::NONE->value,
            'is_active' => true,
        ]);

        app(ProductService::class)->save([
            'item_code' => $product->item_code,
            'name' => $product->name,
            'category_id' => $category->id,
            'hsn_code' => '3809',
            'gst_rate_pct' => 18,
            'uom' => 'KG',
            'standard_price' => 185,
            'floor_price' => 165,
            'landed_cost' => 140,
            'hazard_class' => HazardClass::NONE->value,
            'is_active' => true,
        ], $product->fresh());

        $this->assertSame(2, ProductPriceHistory::where('product_id', $product->id)->count());
        $audit = AuditLog::query()->where('entity_type', Product::class)->where('action', 'updated')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertArrayHasKey('floor_price', $audit->before ?? []);
        $this->assertNotNull($audit->ip);

        $this->expectException(LogicException::class);
        $audit->delete();
    }

    public function test_product_import_supplier_document_grades_settings_and_roles(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        Storage::fake('local');

        Category::create(['name' => 'Auxiliaries', 'code_prefix' => 'AUX', 'is_active' => true]);
        $lines = ["item_code,name,category_code,hsn_code,gst_rate_pct,uom,standard_price,floor_price,hazard_class"];
        for ($i = 1; $i <= 10; $i++) {
            $lines[] = sprintf('AUX-%04d,Product %d,AUX,3809,18,KG,100,90,NONE', $i, $i);
        }
        $file = UploadedFile::fake()->createWithContent('products.csv', implode("\n", $lines));
        $rows = app(ProductService::class)->parseUpload($file);
        $parsed = app(ProductService::class)->validateImportRows($rows);
        $this->assertSame([], $parsed['errors']);
        $this->assertSame(10, app(ProductService::class)->commitImport($parsed['rows']));
        $this->assertSame(10, Product::count());

        $supplier = Supplier::create([
            'code' => 'SUP-0001',
            'name' => 'Atul',
            'type' => 'manufacturer',
            'is_active' => true,
        ]);
        $path = UploadedFile::fake()->create('agreement.pdf', 20)->store('documents/suppliers', 'local');
        $document = Document::create([
            'documentable_type' => $supplier->getMorphClass(),
            'documentable_id' => $supplier->id,
            'label' => 'Agreement',
            'path' => $path,
            'original_name' => 'agreement.pdf',
            'uploaded_by' => $admin->id,
        ]);
        $this->actingAs($admin)->get(route('control.documents.download', $document))->assertOk();

        $customer = Customer::withoutEvents(fn () => Customer::create([
            'customer_code' => 'GAR/CUST/26-27/0001',
            'name' => 'Sri Tex',
            'address' => 'Coimbatore',
            'city' => 'Coimbatore',
            'state_code' => '33',
            'contact_name' => 'Ravi',
            'phone' => '9000000000',
            'payment_term_id' => PaymentTerm::query()->value('id'),
            'owner_id' => $admin->id,
            'credit_limit' => 0,
            'credit_period_days' => 0,
        ]));
        app(GradeService::class)->recalculate();
        $this->assertSame('C', $customer->fresh()->grade?->code);

        app(Settings::class)->put('sales_visits', ['deadline_hours' => 36, 'reminder_hours' => 4, 'auto_mark_overdue' => true]);
        $this->assertSame(36, app(Settings::class)->salesVisits()['deadline_hours']);

        $integration = Integration::create([
            'key' => 'email-secret',
            'status' => 'not_connected',
            'credentials' => ['api_key' => 'super-secret-key'],
        ]);
        $raw = DB::table('integrations')->where('id', $integration->id)->value('credentials');
        $this->assertStringNotContainsString('super-secret-key', (string) $raw);

        Mail::fake();
        Livewire::actingAs($admin)->test(\App\Livewire\Control\IntegrationsPage::class)
            ->set('forms.email.from_email', 'admin@garrisol.in')
            ->set('forms.email.api_key', 'key')
            ->call('sendTest', 'email')
            ->assertSet('forms.email.status', 'connected')
            ->assertSet('flash', 'Email test sent.');

        Livewire::actingAs($admin)->test(\App\Livewire\Control\UsersRolesPage::class)
            ->set('roleName', 'FIELD_CLONE')
            ->call('cloneRole')
            ->assertSet('selectedRole', 'FIELD_CLONE');
        $this->assertTrue(Role::where('name', 'FIELD_CLONE')->exists());

        $agent = User::factory()->create([
            'user_type' => UserType::AGENT,
            'is_active' => true,
            'employee_code' => 'AGT-001',
        ]);
        $agent->assignRole('AGENT');
        DB::table('sessions')->insert([
            'id' => 'session-agent',
            'user_id' => $agent->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => time(),
        ]);
        Livewire::actingAs($admin)->test(\App\Livewire\Control\UsersRolesPage::class)
            ->call('forceLogout', $agent->id);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-agent']);

        $this->assertNotNull(CustomerGrade::where('code', 'A')->first());
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin@garrisol.in',
            'user_type' => UserType::ADMIN,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $user->assignRole('ADMIN');

        return $user;
    }
}
