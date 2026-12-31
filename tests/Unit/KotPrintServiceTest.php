<?php

namespace Tests\Unit;

use App\Services\KotPrintService;
use App\Services\PrinterService;
use Tests\TestCase;

class KotPrintServiceTest extends TestCase
{
    public function test_build_ticket_contains_escpos_commands_and_department_items(): void
    {
        $service = new KotPrintService(new PrinterService());

        $bytes = $service->buildTicket([
            'company' => 'Gupshup Restaurant',
            'department' => 'Kitchen',
            'kot_mode' => 'addon',
            'order_type' => 'dine_in',
            'invoice_no' => 'INV-0001',
            'table_no' => '7',
            'cashier_name' => 'Cashier',
            'waiter_name' => 'Ali',
            'items' => [
                ['item_name' => 'Zinger Burger', 'qty' => 2, 'item_notes' => 'Extra spicy'],
            ],
        ]);

        $this->assertStringStartsWith("\x1B\x40", $bytes);
        $this->assertStringContainsString('Gupshup Restaurant', $bytes);
        $this->assertStringContainsString('KOT - KITCHEN', $bytes);
        $this->assertStringContainsString('*** ADD-ON KOT (NEW ITEMS) ***', $bytes);
        $this->assertStringContainsString('DINE-IN  TABLE #7', $bytes);
        $this->assertStringContainsString('INV-0001', $bytes);
        $this->assertStringContainsString('2 x Zinger Burger', $bytes);
        $this->assertStringContainsString('NOTE: Extra spicy', $bytes);
        $this->assertStringContainsString("\x1D\x56\x42\x00", $bytes);
    }

    public function test_test_print_ticket_is_marked_as_test(): void
    {
        $service = new KotPrintService(new PrinterService());
        $bytes = $service->buildTicket([
            'department' => 'Test Printer',
            'kot_mode' => 'test',
            'items' => [['item_name' => 'Test Item', 'qty' => 1]],
        ]);

        $this->assertStringContainsString('*** TEST PRINT ***', $bytes);
        $this->assertStringContainsString('Test Item', $bytes);
    }
}
