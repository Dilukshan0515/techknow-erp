<?php

namespace App\Services;

use App\Models\Build;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BuildService
{
    // Larger number = bigger board. A case must be >= the motherboard.
    private const FORM_FACTORS = [
        'ITX' => 1, 'MINIITX' => 1,
        'MATX' => 2, 'MICROATX' => 2,
        'ATX' => 3,
        'EATX' => 4,
    ];

    public function __construct(private InventoryService $inventory)
    {
    }

    /** Turn raw form rows into [['product' => Product, 'qty' => int], ...] (duplicates merged). */
    public function lines(array $rows): Collection
    {
        $qty = [];
        foreach ($rows as $r) {
            $id = (int) ($r['product_id'] ?? 0);
            if ($id) {
                $qty[$id] = ($qty[$id] ?? 0) + max(1, (int) ($r['quantity'] ?? 1));
            }
        }

        $products = Product::with('category')->whereIn('id', array_keys($qty))->get()->keyBy('id');

        return collect($qty)
            ->map(fn ($q, $id) => ['product' => $products[$id] ?? null, 'qty' => $q])
            ->filter(fn ($l) => $l['product'])
            ->values();
    }

    /** Compatibility, power and stock check. */
    public function check(Collection $lines): array
    {
        $errors = [];
        $warnings = [];

        $of = fn (string $slug) => $lines->filter(fn ($l) => $l['product']->category?->slug === $slug);
        $cpus = $of('processors-cpu');
        $gpus = $of('graphics-cards-gpu');
        $boards = $of('motherboards');
        $rams = $of('memory-ram');
        $storage = $of('storage');
        $psus = $of('power-supplies-psu');
        $cases = $of('cases');

        $cpu = $cpus->first()['product'] ?? null;
        $board = $boards->first()['product'] ?? null;
        $psu = $psus->first()['product'] ?? null;
        $case = $cases->first()['product'] ?? null;

        // Only one of these per build
        foreach ([['CPU', $cpus], ['motherboard', $boards], ['case', $cases], ['power supply', $psus]] as [$label, $set]) {
            if ($set->sum('qty') > 1) {
                $errors[] = "A build can only have one $label.";
            }
        }

        // Missing parts
        foreach ([['CPU', $cpus], ['motherboard', $boards], ['RAM', $rams], ['storage', $storage],
                  ['power supply', $psus], ['case', $cases]] as [$label, $set]) {
            if ($set->isEmpty()) {
                $warnings[] = "No $label selected yet.";
            }
        }

        // CPU <-> motherboard socket
        if ($cpu && $board) {
            $a = $this->spec($cpu, 'socket');
            $b = $this->spec($board, 'socket');
            if (!$a || !$b) {
                $warnings[] = 'Socket info is missing on the CPU or motherboard, so compatibility cannot be confirmed.';
            } elseif ($a !== $b) {
                $errors[] = "CPU socket ($a) does not match the motherboard socket ($b).";
            }
        }

        // RAM <-> motherboard memory type
        if ($board) {
            foreach ($rams as $l) {
                $a = $this->spec($l['product'], 'ram_type');
                $b = $this->spec($board, 'ram_type');
                if (!$a || !$b) {
                    $warnings[] = "RAM type is missing for {$l['product']->name} or the motherboard.";
                } elseif ($a !== $b) {
                    $errors[] = "{$l['product']->name} is $a but the motherboard uses $b.";
                }
            }
        }

        // Motherboard <-> case size
        if ($board && $case) {
            $bf = self::FORM_FACTORS[$this->normalize($this->spec($board, 'form_factor'))] ?? null;
            $cf = self::FORM_FACTORS[$this->normalize($this->spec($case, 'form_factor'))] ?? null;
            if (!$bf || !$cf) {
                $warnings[] = 'Form factor is missing or unknown on the motherboard or case.';
            } elseif ($bf > $cf) {
                $errors[] = 'The motherboard is too large for this case.';
            }
        }

        // Power budget
        $cpuWatts = $cpu ? (int) data_get($cpu->specs, 'tdp', 0) : 0;
        $gpuWatts = $gpus->sum(fn ($l) => (int) data_get($l['product']->specs, 'tdp', 0) * $l['qty']);
        $estimated = $lines->isEmpty() ? 0 : $cpuWatts + $gpuWatts + 100; // +100W for board, RAM, drives, fans

        if ($psu) {
            $psuWatts = (int) data_get($psu->specs, 'wattage', 0);
            $recommended = (int) ceil($estimated * 1.2);
            if (!$psuWatts) {
                $warnings[] = 'PSU wattage is missing, so the power budget cannot be checked.';
            } elseif ($psuWatts < $estimated) {
                $errors[] = "The {$psuWatts}W power supply is too small. This build needs about {$estimated}W.";
            } elseif ($psuWatts < $recommended) {
                $warnings[] = "The power supply has little headroom. {$recommended}W or more is recommended.";
            }
        }

        // Stock
        foreach ($lines as $l) {
            if ($l['qty'] > $l['product']->stock_qty) {
                $warnings[] = "Only {$l['product']->stock_qty} in stock for {$l['product']->name} (need {$l['qty']}).";
            }
        }

        return [
            'ok' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'estimated_watts' => $estimated,
        ];
    }

    /** Create or update a build with its items. Prices are frozen at save time. */
    public function save(Build $build, array $data, array $rows, int $userId): Build
    {
        return DB::transaction(function () use ($build, $data, $rows, $userId) {
            $lines = $this->lines($rows);
            $parts = $lines->sum(fn ($l) => (float) $l['product']->sell_price * $l['qty']);
            $labor = (float) ($data['labor_cost'] ?? 0);

            $build->fill($data);
            $build->parts_total = $parts;
            $build->total_price = $parts + $labor;

            if (!$build->exists) {
                $build->created_by = $userId;
                $build->status = 'draft';
                $build->build_number = 'TMP-' . uniqid();
            }
            $build->save();

            if (str_starts_with($build->build_number, 'TMP-')) {
                $build->update(['build_number' => 'BLD-' . str_pad((string) $build->id, 5, '0', STR_PAD_LEFT)]);
            }

            $build->items()->delete();
            foreach ($lines as $l) {
                $build->items()->create([
                    'product_id' => $l['product']->id,
                    'quantity' => $l['qty'],
                    'unit_price' => $l['product']->sell_price,
                ]);
            }

            return $build;
        });
    }

    /** Move a build to a new status, adjusting stock when parts are consumed or returned. */
    public function changeStatus(Build $build, string $new, int $userId): void
    {
        $old = $build->status;
        if ($old === $new) {
            return;
        }
        if (in_array($old, ['delivered', 'cancelled'], true)) {
            throw new RuntimeException('This build is closed and its status cannot be changed.');
        }
        if (!in_array($new, $build->nextStatuses(), true)) {
            throw new RuntimeException('A build status cannot move backwards.');
        }

        DB::transaction(function () use ($build, $old, $new, $userId) {
            $build->load('items.product');

            if (!Build::consumesStock($old) && Build::consumesStock($new)) {
                foreach ($build->items as $item) {
                    $this->inventory->move($item->product, -$item->quantity, 'build', $userId,
                        "Used in {$build->build_number}", $build);
                }
            }

            if (Build::consumesStock($old) && $new === 'cancelled') {
                foreach ($build->items as $item) {
                    $this->inventory->move($item->product, $item->quantity, 'return', $userId,
                        "Returned from cancelled {$build->build_number}", $build);
                }
            }

            $build->update(['status' => $new]);
        });
    }

    private function spec(Product $product, string $key): string
    {
        return strtoupper(trim((string) data_get($product->specs, $key, '')));
    }

    private function normalize(string $value): string
    {
        return str_replace([' ', '-', '_'], '', $value);
    }
}
