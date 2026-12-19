<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Suppliers ----------
        $supplierIds = [];
        foreach ([
            ['Nexus Computers', 'Kamal Jayasuriya', '0112345678', 'sales@nexus.test'],
            ['Digital World Lanka', 'Anusha Perera', '0117654321', 'orders@digitalworld.test'],
            ['Silicon Hub', 'Roshan Fernando', '0112223344', 'hello@siliconhub.test'],
        ] as [$name, $contact, $phone, $email]) {
            $supplierIds[] = Supplier::updateOrCreate(
                ['name' => $name],
                ['contact_person' => $contact, 'phone' => $phone, 'email' => $email, 'is_active' => true]
            )->id;
        }

        // ---------- Customers ----------
        foreach ([
            ['Kasun Perera', 'individual', null, '0771234567', 'kasun@example.test', 'Colombo'],
            ['Nimal Silva', 'individual', null, '0712345678', 'nimal@example.test', 'Kandy'],
            ['ABC Traders', 'business', 'ABC Traders (Pvt) Ltd', '0114567890', 'info@abc.test', 'Colombo'],
        ] as [$name, $type, $company, $phone, $email, $city]) {
            Customer::updateOrCreate(
                ['name' => $name],
                compact('type', 'company', 'phone', 'email', 'city')
            );
        }

        // ---------- Technician user ----------
        $tech = User::updateOrCreate(
            ['email' => 'tech@techknow.test'],
            ['name' => 'Tharindu Technician', 'password' => 'Tech@12345']
        );
        $tech->syncRoles('Technician');

        // ---------- Products ----------
        // [category slug, SKU, name, brand, cost, sell, stock, reorder level, warranty months, specs]
        $items = [
            // CPUs
            ['processors-cpu', 'CPU-R5-7600', 'AMD Ryzen 5 7600', 'AMD', 40000, 48000, 8, 4, 36, ['socket' => 'AM5', 'tdp' => '65']],
            ['processors-cpu', 'CPU-R7-7700X', 'AMD Ryzen 7 7700X', 'AMD', 62000, 72000, 5, 3, 36, ['socket' => 'AM5', 'tdp' => '105']],
            ['processors-cpu', 'CPU-R9-7900X', 'AMD Ryzen 9 7900X', 'AMD', 95000, 110000, 3, 3, 36, ['socket' => 'AM5', 'tdp' => '170']],
            ['processors-cpu', 'CPU-R5-5600', 'AMD Ryzen 5 5600', 'AMD', 24000, 29000, 10, 4, 36, ['socket' => 'AM4', 'tdp' => '65']],
            ['processors-cpu', 'CPU-I5-13400', 'Intel Core i5-13400', 'Intel', 38000, 45000, 7, 4, 36, ['socket' => 'LGA1700', 'tdp' => '65']],
            ['processors-cpu', 'CPU-I7-13700K', 'Intel Core i7-13700K', 'Intel', 85000, 98000, 2, 3, 36, ['socket' => 'LGA1700', 'tdp' => '125']],

            // Motherboards
            ['motherboards', 'MB-B650-ATX', 'MSI B650 Gaming Plus', 'MSI', 42000, 52000, 6, 3, 36, ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'ATX']],
            ['motherboards', 'MB-B650M-MATX', 'Gigabyte B650M DS3H', 'Gigabyte', 36000, 44000, 5, 3, 36, ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'mATX']],
            ['motherboards', 'MB-B550-ATX', 'ASUS TUF B550-Plus', 'ASUS', 32000, 39000, 4, 3, 36, ['socket' => 'AM4', 'ram_type' => 'DDR4', 'form_factor' => 'ATX']],
            ['motherboards', 'MB-Z790-ATX', 'ASUS Prime Z790-P', 'ASUS', 58000, 68000, 3, 3, 36, ['socket' => 'LGA1700', 'ram_type' => 'DDR5', 'form_factor' => 'ATX']],
            ['motherboards', 'MB-B760M-MATX', 'MSI B760M Pro DDR4', 'MSI', 28000, 35000, 6, 3, 36, ['socket' => 'LGA1700', 'ram_type' => 'DDR4', 'form_factor' => 'mATX']],

            // RAM
            ['memory-ram', 'RAM-D5-16', 'Corsair Vengeance 16GB DDR5 5600', 'Corsair', 15000, 18000, 12, 5, 60, ['ram_type' => 'DDR5']],
            ['memory-ram', 'RAM-D5-32', 'Kingston Fury 32GB DDR5 6000', 'Kingston', 29000, 35000, 6, 4, 60, ['ram_type' => 'DDR5']],
            ['memory-ram', 'RAM-D4-16', 'Corsair Vengeance 16GB DDR4 3200', 'Corsair', 9500, 12000, 15, 5, 60, ['ram_type' => 'DDR4']],
            ['memory-ram', 'RAM-D4-32', 'G.Skill Ripjaws 32GB DDR4 3600', 'G.Skill', 18000, 22000, 3, 5, 60, ['ram_type' => 'DDR4']],

            // GPUs
            ['graphics-cards-gpu', 'GPU-4060', 'NVIDIA RTX 4060 8GB', 'MSI', 78000, 95000, 4, 3, 36, ['tdp' => '115']],
            ['graphics-cards-gpu', 'GPU-4070', 'NVIDIA RTX 4070 12GB', 'ASUS', 145000, 168000, 3, 2, 36, ['tdp' => '200']],
            ['graphics-cards-gpu', 'GPU-RX7600', 'AMD Radeon RX 7600 8GB', 'Sapphire', 68000, 82000, 5, 3, 36, ['tdp' => '165']],
            ['graphics-cards-gpu', 'GPU-4080', 'NVIDIA RTX 4080 16GB', 'Gigabyte', 285000, 325000, 1, 2, 36, ['tdp' => '320']],

            // Storage
            ['storage', 'SSD-NVME-500', 'Samsung 980 500GB NVMe', 'Samsung', 13000, 16000, 10, 5, 60, null],
            ['storage', 'SSD-NVME-1T', 'Samsung 980 1TB NVMe', 'Samsung', 23000, 28000, 8, 5, 60, null],
            ['storage', 'SSD-NVME-2T', 'WD Black SN770 2TB NVMe', 'WD', 42000, 50000, 4, 3, 60, null],
            ['storage', 'HDD-2T', 'Seagate Barracuda 2TB HDD', 'Seagate', 14000, 17500, 9, 4, 24, null],

            // PSUs
            ['power-supplies-psu', 'PSU-450', 'Cooler Master 450W 80+', 'Cooler Master', 9500, 12000, 6, 4, 36, ['wattage' => '450']],
            ['power-supplies-psu', 'PSU-550', 'Corsair CV550 550W 80+ Bronze', 'Corsair', 12500, 15500, 8, 4, 36, ['wattage' => '550']],
            ['power-supplies-psu', 'PSU-650', 'Corsair RM650e 650W 80+ Gold', 'Corsair', 22000, 27000, 5, 3, 60, ['wattage' => '650']],
            ['power-supplies-psu', 'PSU-850', 'MSI MPG A850G 850W 80+ Gold', 'MSI', 36000, 43000, 2, 3, 60, ['wattage' => '850']],

            // Cases
            ['cases', 'CASE-ATX', 'Antec NX410 ATX Mid Tower', 'Antec', 10000, 13500, 6, 3, 12, ['form_factor' => 'ATX']],
            ['cases', 'CASE-MATX', 'Deepcool Matrexx 40 mATX', 'Deepcool', 7500, 10000, 5, 3, 12, ['form_factor' => 'mATX']],
            ['cases', 'CASE-ITX', 'Cooler Master NR200 ITX', 'Cooler Master', 20000, 25000, 2, 2, 12, ['form_factor' => 'ITX']],

            // Cooling
            ['cooling', 'COOL-AIR', 'Deepcool AK400 CPU Cooler', 'Deepcool', 6500, 8500, 10, 4, 24, null],
            ['cooling', 'COOL-AIO', 'Corsair H100i 240mm AIO', 'Corsair', 28000, 34000, 4, 3, 36, null],

            // Monitor and peripherals
            ['monitors', 'MON-27-165', 'AOC 27" 165Hz Gaming Monitor', 'AOC', 48000, 58000, 5, 3, 36, null],
            ['peripherals', 'PER-KB', 'Logitech K120 Keyboard', 'Logitech', 2200, 3200, 20, 8, 12, null],
            ['peripherals', 'PER-MS', 'Logitech G102 Gaming Mouse', 'Logitech', 4500, 6200, 14, 6, 24, null],
        ];

        $categories = Category::pluck('id', 'slug');

        foreach ($items as $i => [$slug, $sku, $name, $brand, $cost, $sell, $stock, $reorder, $warranty, $specs]) {
            if (!isset($categories[$slug])) {
                $this->command->warn("Category '$slug' not found, skipped $sku. Run: php artisan db:seed");
                continue;
            }

            $product = Product::withTrashed()->where('sku', $sku)->first();
            $isNew = !$product;

            $product ??= new Product();
            $product->fill([
                'category_id' => $categories[$slug],
                'supplier_id' => $supplierIds[$i % count($supplierIds)],
                'sku' => $sku,
                'name' => $name,
                'brand' => $brand,
                'cost_price' => $cost,
                'sell_price' => $sell,
                'reorder_level' => $reorder,
                'warranty_months' => $warranty,
                'specs' => $specs,
                'is_active' => true,
            ]);

            if ($isNew) {
                $product->stock_qty = $stock;
            }
            $product->save();
            if ($product->trashed()) {
                $product->restore();
            }

            if ($isNew) {
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => null,
                    'type' => 'adjustment',
                    'quantity' => $stock,
                    'note' => 'Opening stock (sample data)',
                ]);
            }
        }

        $this->command->info('Sample data ready: ' . Product::count() . ' products.');
    }
}
