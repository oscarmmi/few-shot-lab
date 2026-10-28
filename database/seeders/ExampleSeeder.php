<?php

namespace Database\Seeders;

use App\Models\Example;
use Illuminate\Database\Seeder;

class ExampleSeeder extends Seeder
{
    /**
     * Seed a small, fictional support-ticket dataset for the demo.
     */
    public function run(): void
    {
        $examples = [
            ['label' => 'billing', 'text' => 'I was charged twice for my monthly subscription. Can you refund the duplicate payment?'],
            ['label' => 'billing', 'text' => 'My invoice has the wrong amount and I need a copy of the receipt.'],
            ['label' => 'billing', 'text' => 'Please help me update the credit card on my account before the next renewal.'],
            ['label' => 'shipping', 'text' => 'My order has not arrived yet and the tracking page has not changed for three days.'],
            ['label' => 'shipping', 'text' => 'The package was delivered to the wrong address. How can I get it sent again?'],
            ['label' => 'shipping', 'text' => 'Can I change the delivery address for my order that is still in transit?'],
            ['label' => 'product', 'text' => 'The desk lamp will not turn on even after I charge it overnight.'],
            ['label' => 'product', 'text' => 'How do I connect the wireless keyboard to a second device?'],
            ['label' => 'product', 'text' => 'The blue mug arrived with a crack near the handle.'],
        ];

        foreach ($examples as $example) {
            Example::query()->updateOrCreate(
                ['text' => $example['text']],
                ['label' => $example['label']],
            );
        }
    }
}
