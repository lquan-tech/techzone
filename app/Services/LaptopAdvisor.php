<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class LaptopAdvisor
{
    public const PRIORITIES = [
        'price' => 'Giá thấp',
        'battery' => 'Dung lượng pin',
        'performance' => 'Hiệu năng',
    ];

    public function shortlist(Collection $products, string $priority): Collection
    {
        return $products->sortBy(function (Product $product) use ($priority) {
            $specs = $this->specs($product);
            $rank = match ($priority) {
                'battery' => [-$specs['wh']],
                'performance' => [-(int) $specs['discrete'], -$specs['ram']],
                default => [],
            };

            return [...$rank, $product->startingPrice(), $product->id];
        })->take(3)->values();
    }

    public function summary(Product $product, float $lowest): string
    {
        $specs = $this->specs($product);
        $facts = array_filter([
            $specs['ram'] ? $specs['ram'].' GB RAM' : null,
            $specs['discrete'] ? 'GPU rời' : null,
            $specs['wh'] ? 'pin '.str_replace('.', ',', (string) $specs['wh']).' Wh' : null,
        ]);
        $difference = $product->startingPrice() - $lowest;
        $facts[] = $difference > 0 ? 'cao hơn '.number_format($difference, 0, ',', '.').'₫ so với mẫu rẻ nhất' : 'giá thấp nhất nhóm';

        return implode(' · ', $facts);
    }

    private function specs(Product $product): array
    {
        $specs = $product->specs;
        preg_match('/(\d+(?:[.,]\d+)?)\s*Wh\b/i', $specs['Pin'] ?? '', $battery);
        preg_match('/(?:(\d+)\s*[x×]\s*)?(\d+)\s*GB\b/iu', $specs['RAM'] ?? '', $memory);

        return [
            'wh' => (float) str_replace(',', '.', $battery[1] ?? '0'),
            'ram' => max(1, (int) ($memory[1] ?? 1)) * (int) ($memory[2] ?? 0),
            'discrete' => (bool) preg_match('/\b(?:RTX|GTX|Radeon\s+RX|GeForce\s+MX)\s*\d/i', $specs['Đồ hoạ'] ?? $specs['GPU'] ?? ''),
        ];
    }
}
