<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\GoldPrice;
use App\Models\GoldPurity;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\InventoryService;
use App\Services\SalesService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true) || config('database.default') !== 'mysql') {
            throw new RuntimeException('Data demo hanya dapat dibuat pada MySQL lokal.');
        }

        if (Supplier::query()->where('name', 'DEMO - Pemasok Nusantara')->exists()) {
            $this->command?->warn('Data demo sudah ada. Seeder tidak dijalankan ulang.');

            return;
        }

        $owner = User::query()->where('role', 'owner')->firstOrFail();
        $today = CarbonImmutable::now(config('app.timezone'));

        try {
            DB::transaction(function () use ($owner, $today): void {
                $this->call(CategorySeeder::class);
                $categories = Category::query()->whereIn('code', ['cincin', 'kalung', 'gelang', 'anting', 'liontin', 'emas-batangan'])->orderBy('id')->get();
                $supplier = Supplier::query()->create(['name' => 'DEMO - Pemasok Nusantara', 'address' => 'Data contoh', 'notes' => 'Data demo', 'is_active' => true]);
                $purities = collect([['17K', '17.00', '70.83', 1100000], ['22K', '22.00', '91.67', 1450000], ['24K', '24.00', '99.99', 1600000]])->map(function (array $data) use ($owner, $today): GoldPurity {
                    $purity = GoldPurity::query()->create(['name' => 'DEMO - Emas '.$data[0], 'karat' => $data[1], 'purity_percentage' => $data[2], 'description' => 'Data demo', 'is_active' => true]);
                    GoldPrice::query()->create(['gold_purity_id' => $purity->id, 'selling_price_per_gram' => $data[3], 'effective_at' => $today->subDays(15), 'created_by' => $owner->id]);

                    return $purity;
                });
                $customers = collect(['Ayu', 'Budi', 'Citra', 'Dewi', 'Fajar', 'Indah', 'Rani', 'Sari'])->map(fn (string $name) => app(CustomerService::class)->create(['name' => 'DEMO - '.$name, 'address' => 'Data contoh', 'notes' => 'Data demo'], $owner));
                $items = [];
                $names = ['Cincin Klasik', 'Kalung Rantai', 'Gelang Motif', 'Anting Bunga', 'Liontin Bulat', 'Emas Batangan'];

                Carbon::setTestNow($today->subDays(10)->startOfDay());
                CarbonImmutable::setTestNow($today->subDays(10)->startOfDay());
                for ($i = 0; $i < 30; $i++) {
                    $price = 1800000 + ($i * 125000);
                    $items[] = app(InventoryService::class)->create([
                        'name' => 'DEMO - '.$names[$i % 6].' '.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                        'category_id' => $categories[$i % $categories->count()]->id,
                        'gold_purity_id' => $purities[$i % $purities->count()]->id,
                        'supplier_id' => $supplier->id,
                        'weight_grams' => number_format(1.5 + ($i % 8) * 0.25, 3, '.', ''),
                        'purchase_cost' => $price - 350000,
                        'pricing_type' => 'fixed',
                        'fixed_selling_price' => $price,
                        'received_at' => $today->subDays(10),
                        'notes' => 'Data demo',
                    ], null, $owner);
                }

                $methods = [PaymentMethod::Cash, PaymentMethod::Qris, PaymentMethod::BankTransfer, PaymentMethod::Debit];
                for ($i = 0; $i < 14; $i++) {
                    $when = $today->subDays(6 - intdiv($i, 2))->startOfDay()->addHours(10 + ($i % 2) * 4);
                    if ($when->greaterThan($today)) {
                        $when = $today->subMinutes(14 - $i);
                    }
                    Carbon::setTestNow($when);
                    CarbonImmutable::setTestNow($when);
                    app(SalesService::class)->complete($owner, (string) Str::uuid(), [
                        'items' => [['inventory_item_id' => $items[$i]->id, 'discount_amount' => 0]],
                        'customer_id' => $customers[$i % $customers->count()]->id,
                        'customer_name' => '', 'customer_phone' => '', 'order_discount_amount' => 0,
                        'notes' => 'DEMO - transaksi contoh',
                    ], $methods[$i % count($methods)], (int) $items[$i]->fixed_selling_price, null);
                }
            });
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }

        $this->command?->info('Data demo berhasil dibuat: 30 barang, 14 penjualan, dan 8 pelanggan.');
    }
}
