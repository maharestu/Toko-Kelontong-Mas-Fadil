<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CategoryProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoriesWithProducts = [
            'Sembako' => [
                [
                    'name' => 'Beras Rojolele 5kg',
                    'unit' => 'karung',
                    'stock' => 0,
                    'current_purchase_price' => 65000,
                    'current_selling_price' => 72000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Minyak Goreng Bimoli 1L',
                    'unit' => 'pouch',
                    'stock' => 0,
                    'current_purchase_price' => 17500,
                    'current_selling_price' => 20000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Gula Pasir Gulaku 1kg',
                    'unit' => 'pack',
                    'stock' => 0,
                    'current_purchase_price' => 14500,
                    'current_selling_price' => 17000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Telur Ayam 1kg',
                    'unit' => 'kg',
                    'stock' => 0,
                    'current_purchase_price' => 26000,
                    'current_selling_price' => 29000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Tepung Terigu Segitiga Biru 1kg',
                    'unit' => 'pack',
                    'stock' => 25,
                    'current_purchase_price' => 11500,
                    'current_selling_price' => 14000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Garam Meja Cap Kapal 250g',
                    'unit' => 'bungkus',
                    'stock' => 40,
                    'current_purchase_price' => 2000,
                    'current_selling_price' => 3000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Beras Pandan Wangi 5kg',
                    'unit' => 'karung',
                    'stock' => 12,
                    'current_purchase_price' => 72000,
                    'current_selling_price' => 80000,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
            'Mie & Makanan Instan' => [
                [
                    'name' => 'Indomie Goreng',
                    'unit' => 'bungkus',
                    'stock' => 0,
                    'current_purchase_price' => 2800,
                    'current_selling_price' => 3500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Indomie Ayam Bawang',
                    'unit' => 'bungkus',
                    'stock' => 0,
                    'current_purchase_price' => 2700,
                    'current_selling_price' => 3500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Indomie Soto Mie',
                    'unit' => 'bungkus',
                    'stock' => 60,
                    'current_purchase_price' => 2700,
                    'current_selling_price' => 3500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Mie Sedaap Goreng',
                    'unit' => 'bungkus',
                    'stock' => 48,
                    'current_purchase_price' => 2700,
                    'current_selling_price' => 3500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Pop Mie Rasa Ayam',
                    'unit' => 'cup',
                    'stock' => 24,
                    'current_purchase_price' => 4500,
                    'current_selling_price' => 6000,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
            'Minuman' => [
                [
                    'name' => 'Le Minerale 600ml',
                    'unit' => 'botol',
                    'stock' => 0,
                    'current_purchase_price' => 2500,
                    'current_selling_price' => 3500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Teh Botol Sosro Kotak 250ml',
                    'unit' => 'kotak',
                    'stock' => 0,
                    'current_purchase_price' => 3200,
                    'current_selling_price' => 4500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Kopi Kapal Api Spesial Mix',
                    'unit' => 'sachet',
                    'stock' => 0,
                    'current_purchase_price' => 1500,
                    'current_selling_price' => 2000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Aqua Galon 19L',
                    'unit' => 'galon',
                    'stock' => 15,
                    'current_purchase_price' => 18000,
                    'current_selling_price' => 22000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Teh Pucuk Harum 350ml',
                    'unit' => 'botol',
                    'stock' => 36,
                    'current_purchase_price' => 3000,
                    'current_selling_price' => 4000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Susu Kental Manis Frisian Flag 370g',
                    'unit' => 'kaleng',
                    'stock' => 20,
                    'current_purchase_price' => 11000,
                    'current_selling_price' => 13500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Energen Cokelat',
                    'unit' => 'sachet',
                    'stock' => 50,
                    'current_purchase_price' => 1800,
                    'current_selling_price' => 2500,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
            'Kebersihan & Rumah Tangga' => [
                [
                    'name' => 'Sabun Mandi Lifebuoy Total 10',
                    'unit' => 'batang',
                    'stock' => 0,
                    'current_purchase_price' => 3500,
                    'current_selling_price' => 4500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Deterjen Daia 850g',
                    'unit' => 'bungkus',
                    'stock' => 0,
                    'current_purchase_price' => 16000,
                    'current_selling_price' => 19000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Sabun Cuci Piring Sunlight 650ml',
                    'unit' => 'pouch',
                    'stock' => 22,
                    'current_purchase_price' => 11500,
                    'current_selling_price' => 14000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Pasta Gigi Pepsodent 190g',
                    'unit' => 'pcs',
                    'stock' => 18,
                    'current_purchase_price' => 10500,
                    'current_selling_price' => 13000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Sampo Sunsilk Sachet',
                    'unit' => 'sachet',
                    'stock' => 80,
                    'current_purchase_price' => 800,
                    'current_selling_price' => 1500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Tisu Paseo Smart 250 Sheets',
                    'unit' => 'pack',
                    'stock' => 8,
                    'current_purchase_price' => 9500,
                    'current_selling_price' => 12000,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
            'Bumbu Dapur' => [
                [
                    'name' => 'Kecap Manis Bango 210ml',
                    'unit' => 'pouch',
                    'stock' => 25,
                    'current_purchase_price' => 10500,
                    'current_selling_price' => 13000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Saus Sambal ABC 135ml',
                    'unit' => 'botol',
                    'stock' => 20,
                    'current_purchase_price' => 6500,
                    'current_selling_price' => 8500,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Royco Kaldu Ayam',
                    'unit' => 'sachet',
                    'stock' => 100,
                    'current_purchase_price' => 450,
                    'current_selling_price' => 1000,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
            'Camilan & Biskuit' => [
                [
                    'name' => 'Biskuit Roma Kelapa 300g',
                    'unit' => 'pack',
                    'stock' => 16,
                    'current_purchase_price' => 9500,
                    'current_selling_price' => 12000,
                    'is_active' => true,
                    'image' => null,
                ],
                [
                    'name' => 'Chitato Sapi Panggang 68g',
                    'unit' => 'bungkus',
                    'stock' => 6,
                    'current_purchase_price' => 8500,
                    'current_selling_price' => 10500,
                    'is_active' => true,
                    'image' => null,
                ],
            ],
        ];

        foreach ($categoriesWithProducts as $catName => $products) {
            $category = Category::firstOrCreate(['name' => $catName]);

            foreach ($products as $prodData) {
                Product::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'name' => $prodData['name'],
                    ],
                    $prodData
                );
            }
        }
    }
}
