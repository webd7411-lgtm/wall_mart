<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\KotPrintService;
use App\Services\PrinterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class KotPrinterTest extends TestCase
{
    use RefreshDatabase;

    private int $branchId;
    private $printCalls = [];
    private array $failPrinters = [];
    private ?string $defaultPrinter = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'license.enabled' => false,
            'printer.enabled' => true,
            'printer.width' => 42,
            'printer.cut' => true,
            'printer.default_printer_key' => 'kot_default_printer',
            'restaurant.branch_id' => 1,
        ]);

        $this->branchId = (int) DB::table('branches')->insertGetId([
            'name' => 'Test Branch',
            'address' => 'Test Address',
            'number' => '0300-0000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        config(['restaurant.branch_id' => $this->branchId]);

        $test = $this;
        $fake = Mockery::mock(PrinterService::class);
        $fake->shouldReceive('isAvailable')->andReturnUsing(fn () => true);
        $fake->shouldReceive('defaultPrinter')->andReturnUsing(fn () => $test->defaultPrinterValue());
        $fake->shouldReceive('printBytes')->andReturnUsing(function ($printer, $bytes) use ($test) {
            $test->recordPrint($printer, $bytes);

            if (in_array($printer, $test->failPrintersValue(), true)) {
                return ['success' => false, 'error' => 'Printer offline'];
            }

            return ['success' => true, 'error' => ''];
        });
        $this->app->instance(PrinterService::class, $fake);
    }

    public function recordPrint(string $printer, string $bytes): void
    {
        $this->printCalls[] = ['printer' => $printer, 'bytes' => $bytes];
    }

    public function defaultPrinterValue(): ?string
    {
        return $this->defaultPrinter;
    }

    public function failPrintersValue(): array
    {
        return $this->failPrinters;
    }

    private function department(string $name, ?string $printer): int
    {
        return (int) DB::table('product_departments')->insertGetId([
            'branch_id' => $this->branchId,
            'name' => $name,
            'description' => null,
            'printer_name' => $printer,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function product(string $name, int $departmentId): int
    {
        return (int) DB::table('products')->insertGetId([
            'item_name' => $name,
            'total_m2' => 0,
            'branch_id' => $this->branchId,
            'department_id' => $departmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function saleWithItems(array $items, string $invoice = 'INV-KOT-1'): Sale
    {
        $sale = Sale::create([
            'invoice_no' => $invoice . '-' . uniqid(),
            'branch_id' => $this->branchId,
            'order_type' => 'dine_in',
            'table_no' => '5',
            'total_bill_amount' => 500,
            'total_net' => 500,
            'sale_status' => 'booked',
        ]);

        foreach ($items as $item) {
            DB::table('sale_items')->insert([
                'sale_id' => $sale->id,
                'product_id' => $item['product_id'],
                'product_name' => $item['name'],
                'qty' => $item['qty'],
                'total_pieces' => $item['qty'],
                'price' => 100,
                'total' => 100 * $item['qty'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $sale->fresh();
    }

    public function test_kot_is_sent_to_each_department_printer_and_marks_items_printed(): void
    {
        $kitchen = $this->department('Kitchen', 'Kitchen Printer');
        $bar = $this->department('Bar', 'Bar Printer');
        $burger = $this->product('Burger', $kitchen);
        $cola = $this->product('Cola', $bar);

        $sale = $this->saleWithItems([
            ['product_id' => $burger, 'name' => 'Burger', 'qty' => 2],
            ['product_id' => $cola, 'name' => 'Cola', 'qty' => 1],
        ]);

        $service = app(KotPrintService::class);
        $result = $service->printSaleKot($sale);

        $this->assertSame('printed', $result['status']);
        $this->assertFalse($result['fallback']);
        $this->assertCount(2, $this->printCalls);

        $printers = array_column($this->printCalls, 'printer');
        sort($printers);
        $this->assertSame(['Bar Printer', 'Kitchen Printer'], $printers);

        $kitchenCall = collect($this->printCalls)->firstWhere('printer', 'Kitchen Printer');
        $barCall = collect($this->printCalls)->firstWhere('printer', 'Bar Printer');
        $this->assertStringContainsString('Burger', $kitchenCall['bytes']);
        $this->assertStringNotContainsString('Cola', $kitchenCall['bytes']);
        $this->assertStringContainsString('Cola', $barCall['bytes']);
        $this->assertStringNotContainsString('Burger', $barCall['bytes']);

        foreach ($sale->items()->get() as $item) {
            $this->assertEquals((float) $item->total_pieces, (float) $item->kot_printed_qty);
        }
        $this->assertNotNull($sale->fresh()->kot_printed_at);

        // Second call must not duplicate already printed KOT.
        $second = $service->printSaleKot($sale->fresh());
        $this->assertSame('none', $second['status']);
        $this->assertCount(2, $this->printCalls);
    }

    public function test_unassigned_department_uses_default_printer(): void
    {
        $this->defaultPrinter = 'Default Printer';
        $kitchen = $this->department('Kitchen', null);
        $burger = $this->product('Burger', $kitchen);
        $sale = $this->saleWithItems([
            ['product_id' => $burger, 'name' => 'Burger', 'qty' => 1],
        ]);

        $result = app(KotPrintService::class)->printSaleKot($sale);

        $this->assertSame('printed', $result['status']);
        $this->assertCount(1, $this->printCalls);
        $this->assertSame('Default Printer', $this->printCalls[0]['printer']);
    }

    public function test_failed_department_is_not_marked_and_retry_only_prints_failed_department(): void
    {
        $kitchen = $this->department('Kitchen', 'Kitchen Printer');
        $bar = $this->department('Bar', 'Bar Printer');
        $burger = $this->product('Burger', $kitchen);
        $cola = $this->product('Cola', $bar);
        $sale = $this->saleWithItems([
            ['product_id' => $burger, 'name' => 'Burger', 'qty' => 2],
            ['product_id' => $cola, 'name' => 'Cola', 'qty' => 1],
        ]);

        $this->failPrinters = ['Kitchen Printer'];

        $service = app(KotPrintService::class);
        $first = $service->printSaleKot($sale->fresh());

        $this->assertSame('partial', $first['status']);
        $this->assertCount(2, $this->printCalls);

        $items = $sale->items()->with('product')->get()->keyBy('product_name');
        $this->assertEquals(0, (float) $items['Burger']->kot_printed_qty);
        $this->assertEquals(1, (float) $items['Cola']->kot_printed_qty);

        // Retry after the kitchen printer is back online.
        $this->failPrinters = [];
        $second = $service->printSaleKot($sale->fresh());

        $this->assertSame('printed', $second['status']);
        $this->assertSame('addon', $second['kot_mode']);
        $this->assertCount(3, $this->printCalls);
        $this->assertSame('Kitchen Printer', $this->printCalls[2]['printer']);
        $this->assertStringContainsString('Burger', $this->printCalls[2]['bytes']);
        $this->assertStringNotContainsString('Cola', $this->printCalls[2]['bytes']);

        foreach ($sale->items()->get() as $item) {
            $this->assertEquals((float) $item->total_pieces, (float) $item->kot_printed_qty);
        }
    }

    public function test_missing_printer_returns_fallback_without_marking_items_printed(): void
    {
        $kitchen = $this->department('Kitchen', null);
        $burger = $this->product('Burger', $kitchen);
        $sale = $this->saleWithItems([
            ['product_id' => $burger, 'name' => 'Burger', 'qty' => 1],
        ]);

        $result = app(KotPrintService::class)->printSaleKot($sale);

        $this->assertSame('no_printers', $result['status']);
        $this->assertTrue($result['fallback']);
        $this->assertCount(0, $this->printCalls);
        $this->assertNotEmpty($result['missing']);
        $this->assertSame('Kitchen', $result['missing'][0]['department']);
        $this->assertEquals(0, (float) $sale->items()->first()->kot_printed_qty);
        $this->assertNull($sale->fresh()->kot_printed_at);
    }

    public function test_print_endpoint_prints_to_department_printer(): void
    {
        $kitchen = $this->department('Kitchen', 'Kitchen Printer');
        $burger = $this->product('Burger', $kitchen);
        $sale = $this->saleWithItems([
            ['product_id' => $burger, 'name' => 'Burger', 'qty' => 1],
        ]);

        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'sales.view', 'guard_name' => 'web']);
        $user->givePermissionTo($permission);

        $response = $this->actingAs($user)->postJson("/sales/{$sale->id}/kot/print");

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'printed')
            ->assertJsonPath('fallback', false)
            ->assertJsonPath('groups.0.printer', 'Kitchen Printer');

        $this->assertCount(1, $this->printCalls);
        $this->assertNotNull($sale->fresh()->kot_printed_at);
    }

    public function test_department_printer_can_be_saved(): void
    {
        $kitchen = $this->department('Kitchen', null);

        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(['name' => 'product.departments.edit', 'guard_name' => 'web']);
        $user->givePermissionTo($permission);

        $response = $this->actingAs($user)->postJson("/product-departments/{$kitchen}/printer", [
            'printer_name' => 'Kitchen Printer',
        ]);

        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertSame('Kitchen Printer', DB::table('product_departments')->where('id', $kitchen)->value('printer_name'));
    }
}
