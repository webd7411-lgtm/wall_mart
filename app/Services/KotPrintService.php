<?php

namespace App\Services;

use App\Helpers\BranchHelper;
use App\Models\EcommerceOrder;
use App\Models\Product;
use App\Models\ProductDepartment;
use App\Models\Sale;
use App\Models\Setting;

class KotPrintService
{
    public function __construct(private PrinterService $printers)
    {
    }

    public function canAutoPrint(): bool
    {
        return $this->printers->isAvailable();
    }

    /**
     * Resolve each item's department and group items by target printer.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{groups: array<int, array<string, mixed>>, missing: array<int, array<string, mixed>>}
     */
    public function plan(array $items, ?int $branchId = null): array
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();
        $defaultPrinter = $this->printers->defaultPrinter($branchId);

        $productIds = [];
        foreach ($items as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            if ($pid > 0) {
                $productIds[$pid] = $pid;
            }
        }

        $products = [];
        if (! empty($productIds)) {
            $products = Product::withoutBranch()
                ->withTrashed()
                ->whereIn('id', array_values($productIds))
                ->get(['id', 'department_id'])
                ->keyBy('id');
        }

        $departmentIds = [];
        foreach ($products as $product) {
            $did = (int) ($product->department_id ?? 0);
            if ($did > 0) {
                $departmentIds[$did] = $did;
            }
        }

        $departments = [];
        if (! empty($departmentIds)) {
            $departments = ProductDepartment::withoutBranch()
                ->whereIn('id', array_values($departmentIds))
                ->get()
                ->keyBy('id');
        }

        $groups = [];
        $missing = [];

        foreach ($items as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $product = $pid > 0 ? ($products[$pid] ?? null) : null;
            $departmentId = (int) ($product->department_id ?? 0);
            $department = $departmentId > 0 ? ($departments[$departmentId] ?? null) : null;

            $printer = trim((string) ($department->printer_name ?? ''));
            if ($printer === '' && $defaultPrinter) {
                $printer = $defaultPrinter;
            }

            $departmentName = $department ? trim((string) $department->name) : 'General';

            if ($printer === '') {
                $missing[] = [
                    'item' => (string) ($item['item_name'] ?? 'Item'),
                    'department' => $departmentName,
                    'sale_item_id' => (int) ($item['sale_item_id'] ?? 0),
                ];
                continue;
            }

            if (! isset($groups[$printer])) {
                $groups[$printer] = [
                    'printer' => $printer,
                    'departments' => [],
                    'items' => [],
                ];
            }

            $groups[$printer]['departments'][$departmentName] = true;
            $groups[$printer]['items'][] = array_merge($item, [
                'department_name' => $departmentName,
            ]);
        }

        $result = [];
        foreach ($groups as $group) {
            $result[] = [
                'printer' => $group['printer'],
                'departments' => array_keys($group['departments']),
                'department_label' => implode(' + ', array_keys($group['departments'])),
                'items' => $group['items'],
            ];
        }

        return ['groups' => $result, 'missing' => $missing];
    }

    /**
     * Print every printer group in the plan.
     *
     * @return array<int, array{printer: string, departments: array<int, string>, department_label: string, items_count: int, success: bool, error: string}>
     */
    public function printPlan(array $plan, array $context, ?int $branchId = null): array
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();
        $results = [];

        foreach (($plan['groups'] ?? []) as $group) {
            $ticketContext = array_merge($context, [
                'company' => $context['company'] ?? $this->companyName($branchId),
                'department' => $group['department_label'] ?? '',
                'items' => $group['items'] ?? [],
            ]);

            $bytes = $this->buildTicket($ticketContext);
            $print = $this->printers->printBytes((string) $group['printer'], $bytes);

            $results[] = [
                'printer' => (string) $group['printer'],
                'departments' => $group['departments'] ?? [],
                'department_label' => (string) ($group['department_label'] ?? ''),
                'items_count' => count($group['items'] ?? []),
                'success' => (bool) ($print['success'] ?? false),
                'error' => (string) ($print['error'] ?? ''),
            ];
        }

        return $results;
    }

    /**
     * Build the pending KOT items for a sale without writing to the database.
     *
     * @return array<string, mixed>
     */
    public function prepareSaleTicket(Sale $sale): array
    {
        $hadPrevKot = ! empty($sale->kot_printed_at);
        $rawSaleItems = $sale->items()->with('product')->get();
        $deltaItems = [];
        $fullItems = [];
        $currentQtyByItem = [];

        foreach ($rawSaleItems as $item) {
            $currentQty = (float) ($item->total_pieces > 0 ? $item->total_pieces : ($item->qty ?: 1));
            $prevPrinted = (float) ($item->kot_printed_qty ?? 0);
            $newQty = max(0, round($currentQty - $prevPrinted, 3));
            $currentQtyByItem[(int) $item->id] = $currentQty;

            $dealItems = $item->deal_items;
            if (is_string($dealItems)) {
                $dealItems = json_decode($dealItems, true);
            }

            if (is_array($dealItems) && count($dealItems) > 0) {
                $dealLabel = $item->product_name ?: 'Deal';
                $dealNote = trim(($item->item_notes ? $item->item_notes . ' | ' : '') . 'Deal: ' . $dealLabel);
                $ratio = ($currentQty > 0 && $newQty > 0) ? ($newQty / $currentQty) : 0;

                foreach ($dealItems as $comp) {
                    $cFullQty = (float) ($comp['qty'] ?? 1);
                    $cNewQty = $ratio > 0 ? round($cFullQty * $ratio, 3) : 0;
                    $entry = [
                        'sale_item_id' => (int) $item->id,
                        'is_deal' => true,
                        'current_qty' => $currentQty,
                        'product_id' => (int) ($comp['product_id'] ?? 0),
                        'item_name'  => (string) ($comp['name'] ?? 'Item'),
                        'size_val'   => '',
                        'qty'        => $cFullQty,
                        'total_pieces' => $cFullQty,
                        'item_notes' => $dealNote,
                    ];
                    $fullItems[] = $entry;
                    if ($cNewQty > 0) {
                        $deltaEntry = $entry;
                        $deltaEntry['qty'] = $cNewQty;
                        $deltaEntry['total_pieces'] = $cNewQty;
                        $deltaItems[] = $deltaEntry;
                    }
                }
            } else {
                $displayName = trim((string) ($item->product_name ?? ''));
                if ($displayName === '') {
                    $displayName = optional($item->product)->item_name ?? 'Item';
                }
                $entry = [
                    'sale_item_id' => (int) $item->id,
                    'is_deal' => false,
                    'current_qty' => $currentQty,
                    'product_id' => $item->product_id,
                    'item_name'  => $displayName,
                    'size_val'   => '',
                    'qty'        => $currentQty,
                    'total_pieces' => $currentQty,
                    'item_notes' => $item->item_notes ?? '',
                ];
                $fullItems[] = $entry;
                if ($newQty > 0) {
                    $deltaEntry = $entry;
                    $deltaEntry['qty'] = $newQty;
                    $deltaEntry['total_pieces'] = $newQty;
                    $deltaItems[] = $deltaEntry;
                }
            }
        }

        // Reprinting a previously printed bill must never send the old items to the kitchen again.
        $kotMode = 'normal';
        if ($hadPrevKot && count($deltaItems) > 0) {
            $kotMode = 'addon';
            $itemsToPrint = $deltaItems;
        } elseif ($hadPrevKot) {
            $kotMode = 'none';
            $itemsToPrint = [];
        } else {
            $itemsToPrint = $fullItems;
        }

        return [
            'had_prev_kot' => $hadPrevKot,
            'kot_mode' => $kotMode,
            'items' => $itemsToPrint,
            'delta_items' => $deltaItems,
            'full_items' => $fullItems,
            'all_current_qty' => $currentQtyByItem,
        ];
    }

    /**
     * Mark the given sale items as printed (sale item id => printed qty).
     *
     * @param array<int, float|int> $quantities
     */
    public function markSaleTicketPrinted(Sale $sale, array $quantities): void
    {
        if (empty($quantities)) {
            return;
        }

        $items = $sale->items()->whereIn('id', array_keys($quantities))->get();
        foreach ($items as $item) {
            if (array_key_exists((int) $item->id, $quantities)) {
                $item->kot_printed_qty = $quantities[(int) $item->id];
                $item->save();
            }
        }

        $sale->kot_printed_at = now();
        $sale->save();
    }

    /**
     * Automatically print the pending KOT for a sale, grouped by department printer.
     *
     * @return array<string, mixed>
     */
    public function printSaleKot(Sale $sale): array
    {
        $ticket = $this->prepareSaleTicket($sale);
        $kotMode = (string) $ticket['kot_mode'];

        if ($kotMode === 'none' || empty($ticket['items'])) {
            return [
                'status' => 'none',
                'kot_mode' => 'none',
                'groups' => [],
                'missing' => [],
                'fallback' => false,
                'message' => 'No new items to print. KOT was already printed.',
            ];
        }

        if (! $this->canAutoPrint()) {
            return [
                'status' => 'no_printers',
                'kot_mode' => $kotMode,
                'groups' => [],
                'missing' => [],
                'fallback' => true,
                'message' => 'Automatic printer support is not available on this server.',
            ];
        }

        $branchId = $sale->branch_id ?: null;
        $plan = $this->plan($ticket['items'], $branchId);

        if (empty($plan['groups'])) {
            return [
                'status' => 'no_printers',
                'kot_mode' => $kotMode,
                'groups' => [],
                'missing' => $plan['missing'],
                'fallback' => true,
                'message' => 'No department has a printer assigned and no default printer is set.',
            ];
        }

        $results = $this->printPlan($plan, $this->saleContext($sale, $kotMode), $branchId);

        // Mark only sale items whose every department group was queued successfully.
        $requiredByItem = [];
        foreach ($plan['groups'] as $index => $group) {
            $ok = ! empty($results[$index]['success']);
            foreach (($group['items'] ?? []) as $entry) {
                $sid = (int) ($entry['sale_item_id'] ?? 0);
                if ($sid > 0) {
                    $requiredByItem[$sid][] = $ok;
                }
            }
        }
        foreach ($plan['missing'] as $missingEntry) {
            $sid = (int) ($missingEntry['sale_item_id'] ?? 0);
            if ($sid > 0) {
                $requiredByItem[$sid][] = false;
            }
        }

        $toMark = [];
        foreach ($requiredByItem as $sid => $flags) {
            if (! in_array(false, $flags, true)) {
                $toMark[$sid] = $ticket['all_current_qty'][$sid] ?? null;
            }
        }
        $toMark = array_filter($toMark, fn ($qty) => $qty !== null);
        $this->markSaleTicketPrinted($sale, $toMark);

        $successCount = 0;
        $failCount = 0;
        foreach ($results as $result) {
            if (! empty($result['success'])) {
                $successCount++;
            } else {
                $failCount++;
            }
        }

        if ($failCount === 0 && empty($plan['missing'])) {
            $status = 'printed';
        } elseif ($successCount > 0) {
            $status = 'partial';
        } else {
            $status = 'failed';
        }

        return [
            'status' => $status,
            'kot_mode' => $kotMode,
            'groups' => $results,
            'missing' => $plan['missing'],
            'fallback' => false,
            'message' => $status === 'printed' ? 'KOT sent to all department printers.' : 'Some KOT items could not be printed.',
        ];
    }

    /**
     * Build the ESC/POS header context for a sale KOT.
     *
     * @return array<string, mixed>
     */
    public function saleContext(Sale $sale, string $kotMode): array
    {
        $waiterName = trim((string) ($sale->waiter_name ?? ''));
        if ($waiterName === '' && ! empty($sale->waiter_id)) {
            $waiterName = (string) (optional(\App\Models\Waiter::find($sale->waiter_id))->name ?? '');
        }

        $riderName = trim((string) ($sale->rider_name ?? ''));
        if ($riderName === '' && ! empty($sale->rider_id)) {
            $riderName = (string) (optional(\App\Models\Rider::find($sale->rider_id))->name ?? '');
        }

        $customerName = '';
        try {
            $customerName = (string) (optional($sale->customer_relation)->name ?? '');
        } catch (\Throwable) {
            $customerName = '';
        }

        return [
            'company' => $this->companyName($sale->branch_id ?: null),
            'kot_mode' => $kotMode,
            'order_type' => (string) ($sale->order_type ?? ''),
            'invoice_no' => (string) ($sale->invoice_no ?? ''),
            'table_no' => $sale->table_no,
            'token_no' => $sale->token_no,
            'walkin_name' => (string) ($sale->walkin_name ?? ''),
            'cashier_name' => (string) (optional($sale->user)->name ?? ''),
            'waiter_name' => $waiterName,
            'rider_name' => $riderName,
            'customer_name' => $customerName,
            'order_notes' => (string) ($sale->order_notes ?? ''),
        ];
    }

    /**
     * Automatically print an online order KOT grouped by department printer.
     *
     * @return array<string, mixed>
     */
    public function printOnlineOrderKot(EcommerceOrder $order): array
    {
        if (! $this->canAutoPrint()) {
            return [
                'status' => 'no_printers',
                'groups' => [],
                'missing' => [],
                'fallback' => true,
                'message' => 'Automatic printer support is not available on this server.',
            ];
        }

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'product_id' => (int) ($item->product_id ?? 0),
                'item_name' => (string) ($item->product_name ?? 'Item'),
                'qty' => (float) ($item->quantity ?? 1),
                'item_notes' => '',
            ];
        }

        if (empty($items)) {
            return [
                'status' => 'none',
                'groups' => [],
                'missing' => [],
                'fallback' => true,
                'message' => 'Order has no items.',
            ];
        }

        $branchId = $order->branch_id ?: null;
        $plan = $this->plan($items, $branchId);
        if (empty($plan['groups'])) {
            return [
                'status' => 'no_printers',
                'groups' => [],
                'missing' => $plan['missing'],
                'fallback' => true,
                'message' => 'No department has a printer assigned and no default printer is set.',
            ];
        }

        $context = [
            'company' => $this->companyName($branchId),
            'kot_mode' => 'normal',
            'order_type' => 'online',
            'invoice_no' => (string) ($order->order_number ?? ''),
            'customer_name' => (string) ($order->shipping_name ?? ''),
            'order_notes' => (string) ($order->order_notes ?? ''),
        ];
        $results = $this->printPlan($plan, $context, $branchId);

        $successCount = 0;
        $failCount = 0;
        foreach ($results as $result) {
            if (! empty($result['success'])) {
                $successCount++;
            } else {
                $failCount++;
            }
        }

        if ($failCount === 0 && empty($plan['missing'])) {
            $status = 'printed';
        } elseif ($successCount > 0) {
            $status = 'partial';
        } else {
            $status = 'failed';
        }

        return [
            'status' => $status,
            'groups' => $results,
            'missing' => $plan['missing'],
            'fallback' => false,
            'message' => $status === 'printed' ? 'KOT sent to all department printers.' : 'Some KOT items could not be printed.',
        ];
    }

    public function testPrinter(string $printer, ?int $branchId = null): array
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();
        $bytes = $this->buildTicket([
            'company' => $this->companyName($branchId),
            'department' => 'TEST PRINT',
            'kot_mode' => 'test',
            'order_type' => 'test',
            'invoice_no' => 'TEST-' . now()->format('His'),
            'cashier_name' => 'System',
            'items' => [
                ['item_name' => 'Printer Test Item', 'qty' => 1, 'item_notes' => 'Printer is working correctly'],
            ],
        ]);

        return $this->printers->printBytes($printer, $bytes);
    }

    public function companyName(?int $branchId = null): string
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();
        try {
            $name = trim((string) Setting::get('company_name', '', $branchId));
        } catch (\Throwable) {
            $name = '';
        }

        return $name !== '' ? $name : 'Gupshup Restaurant';
    }

    /**
     * Build a compact 80mm ESC/POS KOT ticket.
     */
    public function buildTicket(array $context): string
    {
        $width = max(28, (int) config('printer.width', 42));
        $text = fn ($value) => $this->ascii((string) $value);
        $center = "\x1B\x61\x01";
        $left = "\x1B\x61\x00";
        $boldOn = "\x1B\x45\x01";
        $boldOff = "\x1B\x45\x00";
        $doubleOn = "\x1D\x21\x11";
        $doubleOff = "\x1D\x21\x00";

        $company = trim($text($context['company'] ?? '')) ?: 'Gupshup Restaurant';
        $department = trim($text($context['department'] ?? '')) ?: 'KITCHEN';
        $kotMode = (string) ($context['kot_mode'] ?? 'normal');
        $orderType = (string) ($context['order_type'] ?? '');
        $items = $context['items'] ?? [];

        $out = "\x1B\x40"; // initialize
        $out .= $center . $boldOn . $this->wrapLines($company, $width) . "\n" . $boldOff;
        $out .= $center . $boldOn . 'KOT - ' . strtoupper($department) . "\n" . $boldOff;

        if ($kotMode === 'addon') {
            $out .= $center . '*** ADD-ON KOT (NEW ITEMS) ***' . "\n";
        } elseif ($kotMode === 'test') {
            $out .= $center . '*** TEST PRINT ***' . "\n";
        } else {
            $out .= $center . 'KITCHEN ORDER TICKET' . "\n";
        }

        // Order type and table/token/number, big text.
        $headline = '';
        if ($kotMode === 'test') {
            $headline = 'TEST PRINT';
        } elseif ($orderType === 'dine_in') {
            $headline = 'DINE-IN  TABLE #' . ($context['table_no'] ?? '-');
        } elseif ($orderType === 'takeaway') {
            $headline = 'TAKEAWAY  TOKEN #' . ($context['token_no'] ?? '-');
        } elseif ($orderType === 'online') {
            $headline = 'ONLINE ORDER #' . ($context['invoice_no'] ?? '-');
        } else {
            $label = trim((string) ($context['walkin_name'] ?? ''));
            $headline = 'DELIVERY  ' . ($label !== '' ? $label : 'ORDER');
        }

        $out .= $center . $doubleOn . $this->wrapLines($text($headline), max(16, (int) floor($width / 2))) . "\n" . $doubleOff;

        if ($kotMode !== 'test' && $orderType !== 'online') {
            $out .= $center . 'Order #: ' . $text($context['invoice_no'] ?? '-') . "\n";
        }

        $out .= $left;
        $out .= 'Date: ' . now()->format('d/m/Y') . '  Time: ' . now()->format('h:i A') . "\n";
        if (! empty($context['cashier_name'])) {
            $out .= 'Cashier: ' . $text($context['cashier_name']) . "\n";
        }
        if (! empty($context['waiter_name'])) {
            $out .= 'Waiter: ' . $text($context['waiter_name']) . "\n";
        }
        if (! empty($context['rider_name'])) {
            $out .= 'Rider: ' . $text($context['rider_name']) . "\n";
        }
        if ($orderType === 'online' && ! empty($context['customer_name'])) {
            $out .= 'Customer: ' . $text($context['customer_name']) . "\n";
        }

        $out .= str_repeat('-', $width) . "\n";
        $out .= $boldOn . $this->padColumns('ITEM', 'QTY', $width) . "\n" . $boldOff;
        $out .= str_repeat('-', $width) . "\n";

        if (empty($items)) {
            $out .= "No items\n";
        }

        foreach ($items as $item) {
            $name = trim($text($item['item_name'] ?? 'Item'));
            $qty = $this->formatQty($item['qty'] ?? 1);
            $line = $qty . ' x ' . $name;
            $wrapped = $this->wrapLines($line, $width);
            $out .= $boldOn . $wrapped . "\n" . $boldOff;

            $note = trim($text($item['item_notes'] ?? ''));
            if ($note !== '') {
                foreach (explode("\n", $note) as $noteLine) {
                    $noteLine = trim($noteLine);
                    if ($noteLine === '') {
                        continue;
                    }
                    $wrappedNote = $this->wrapLines($noteLine, max(8, $width - 8));
                    $out .= '  NOTE: ' . str_replace("\n", "\n        ", $wrappedNote) . "\n";
                }
            }
        }

        $out .= str_repeat('-', $width) . "\n";

        $orderNotes = trim($text($context['order_notes'] ?? ''));
        if ($orderNotes !== '') {
            $out .= $boldOn . "SPECIAL INSTRUCTIONS:\n" . $boldOff;
            $out .= $this->wrapLines($orderNotes, $width) . "\n";
            $out .= str_repeat('-', $width) . "\n";
        }

        $out .= $center . '*** KOT - ' . strtoupper($department) . ' ***' . "\n";
        $out .= $center . now()->format('d/m/Y h:i A') . "\n";

        $out .= "\n\n\n";
        if (config('printer.cut', true)) {
            $out .= "\x1D\x56\x42\x00";
        }

        return $out;
    }

    private function formatQty($qty): string
    {
        $qty = (float) $qty;
        if (abs($qty - round($qty)) < 0.0001) {
            return (string) (int) round($qty);
        }

        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
    }

    private function padColumns(string $left, string $right, int $width): string
    {
        $left = $this->ascii($left);
        $right = $this->ascii($right);
        $spaces = max(1, $width - strlen($left) - strlen($right));

        return $left . str_repeat(' ', $spaces) . $right;
    }

    private function wrapLines(string $value, int $width, string $indent = ''): string
    {
        $value = $this->ascii($value);
        $width = max(8, $width);
        $lines = [];
        foreach (explode("\n", $value) as $paragraph) {
            $wrapped = wordwrap($paragraph, $width, "\n", true);
            foreach (explode("\n", $wrapped) as $line) {
                $lines[] = $indent . $line;
            }
        }

        return implode("\n", $lines);
    }

    private function ascii(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($converted !== false && $converted !== '') {
                $value = $converted;
            } elseif ($converted === '') {
                $value = '';
            }
        }

        return (string) preg_replace('/[^\x20-\x7E\n]/', '?', $value);
    }
}
