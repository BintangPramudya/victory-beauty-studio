<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Seeder;

class TreatmentSeeder extends Seeder
{
    public function run(): void
    {
        $catTreatment = Category::firstOrCreate(
            ['slug' => 'treatment-perawatan'],
            ['name' => 'Treatment / Perawatan']
        );

        $treatments = [
            ['name' => 'Facial Treatment Basic', 'sku' => 'TRT001', 'price' => 250000, 'purchase_price' => 0, 'description' => 'Perawatan wajah dasar: pembersihan, ekstraksi, masker, dan toner.'],
            ['name' => 'Facial Treatment Brightening', 'sku' => 'TRT002', 'price' => 380000, 'purchase_price' => 0, 'description' => 'Perawatan wajah pencerahan dengan serum Vitamin C.'],
            ['name' => 'Body Massage Aromatherapy', 'sku' => 'TRT003', 'price' => 200000, 'purchase_price' => 0, 'description' => 'Pijat aromaterapi seluruh tubuh dengan minyak lavender.'],
            ['name' => 'Body Scrub & Lotion', 'sku' => 'TRT004', 'price' => 180000, 'purchase_price' => 0, 'description' => 'Scrub tubuh green tea diikuti body lotion pelembab.'],
            ['name' => 'Hair Treatment Masker', 'sku' => 'TRT005', 'price' => 150000, 'purchase_price' => 0, 'description' => 'Perawatan rambut dengan masker Keratin.'],
            ['name' => 'Diamond Peel Microdermabrasion', 'sku' => 'TRT007', 'price' => 450000, 'purchase_price' => 0, 'description' => 'Perawatan eksfoliasi lanjutan untuk mengangkat sel kulit mati.'],
            ['name' => 'LED Light Therapy', 'sku' => 'TRT009', 'price' => 300000, 'purchase_price' => 0, 'description' => 'Terapi cahaya LED untuk anti-aging dan jerawat.'],
        ];

        foreach ($treatments as $t) {
            Product::updateOrCreate(
                ['sku' => $t['sku']],
                array_merge($t, [
                    'category_id' => $catTreatment->id,
                    'type' => 'treatment',
                    'stock' => 0,
                ])
            );
        }
    }
}
