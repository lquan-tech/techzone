<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductImageGenerator
{
    /**
     * Sinh 3 ảnh SVG cho một sản phẩm và gán vào thumbnail + product_images.
     *
     * @return array<int, string> đường dẫn tương đối trong public/
     */
    public function generate(Product $product): array
    {
        // Không ghi đè nếu sản phẩm đã có ảnh thật (WebP/PNG/JPG) tồn tại trên ổ đĩa
        if ($product->thumbnail && ! str_ends_with($product->thumbnail, '.svg') && file_exists(public_path($product->thumbnail))) {
            return [$product->thumbnail];
        }

        $directory = public_path('images/products');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $palette = $this->palette($product->category?->slug);
        $paths = [];

        foreach ([1, 2, 3] as $variant) {
            $fileName = $product->slug.'-'.$variant.'.svg';
            file_put_contents(
                $directory.DIRECTORY_SEPARATOR.$fileName,
                $this->render($product, $palette, $variant)
            );

            $paths[] = 'images/products/'.$fileName;
        }

        $product->forceFill(['thumbnail' => $paths[0]])->save();

        $product->images()->delete();

        foreach ($paths as $index => $path) {
            $product->images()->create([
                'path' => $path,
                'sort_order' => $index,
            ]);
        }

        return $paths;
    }

    private function palette(?string $categorySlug): array
    {
        return match ($categorySlug) {
            'macbook' => ['#1e293b', '#64748b', '#cbd5e1', '#f1f5f9'],
            'dien-thoai' => ['#4c1d95', '#8b5cf6', '#c4b5fd', '#f5f3ff'],
            'tablet' => ['#115e59', '#14b8a6', '#99f6e4', '#f0fdfa'],
            'pc-man-hinh' => ['#1e3a8a', '#4f46e5', '#a5b4fc', '#eef2ff'],
            'phu-kien' => ['#92400e', '#f59e0b', '#fde68a', '#fffbeb'],
            default => ['#0b2a5b', '#0b63ce', '#93c5fd', '#eff6ff'],
        };
    }

    private function template(?string $categorySlug): string
    {
        return match ($categorySlug) {
            'dien-thoai' => 'phone',
            'tablet' => 'tablet',
            'pc-man-hinh' => 'pc',
            'phu-kien' => 'accessory',
            default => 'laptop',
        };
    }

    private function render(Product $product, array $palette, int $variant): string
    {
        [$from, $to, $accent, $light] = $palette;
        $template = $this->template($product->category?->slug);

        $brand = $this->escape(mb_strtoupper($product->brand?->name ?? 'TECHZONE'));
        $categoryName = $this->escape($product->category?->name ?? 'Sản phẩm');
        $nameLines = $this->wrap($product->name, 32, 2);

        $device = match ($template) {
            'phone' => $this->phone($variant),
            'tablet' => $this->tablet($variant),
            'pc' => $this->pc($variant),
            'accessory' => $this->accessory($variant),
            default => $this->laptop($variant),
        };

        $title = '';
        $y = 512;
        foreach ($nameLines as $index => $line) {
            $size = $index === 0 ? 27 : 24;
            $title .= sprintf(
                '<text x="52" y="%d" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="%d" font-weight="700">%s</text>',
                $y,
                $size,
                $this->escape($line)
            );
            $y += 30;
        }

        $chip = sprintf(
            '<g><rect x="52" y="56" rx="16" width="%d" height="32" fill="#ffffff" fill-opacity="0.16"/>'
            .'<text x="68" y="78" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="14" font-weight="600">%s</text></g>',
            max(112, mb_strlen($categoryName) * 8 + 34),
            $categoryName
        );

        if ($variant === 3) {
            return $this->specCard($product, $palette, $brand, $nameLines, $chip);
        }

        $transform = $variant === 2
            ? 'transform="translate(400 300) rotate(-6) scale(1.04) translate(-400 -300)"'
            : '';

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="{$this->escape($product->name)}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$from}"/>
      <stop offset="100%" stop-color="{$to}"/>
    </linearGradient>
    <linearGradient id="screen" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$light}" stop-opacity="0.95"/>
      <stop offset="100%" stop-color="{$accent}" stop-opacity="0.55"/>
    </linearGradient>
    <filter id="shadow" x="-30%" y="-30%" width="160%" height="160%">
      <feDropShadow dx="0" dy="18" stdDeviation="18" flood-color="#020617" flood-opacity="0.35"/>
    </filter>
  </defs>

  <rect width="800" height="600" fill="url(#bg)"/>
  <circle cx="690" cy="90" r="180" fill="#ffffff" opacity="0.07"/>
  <circle cx="120" cy="520" r="210" fill="#ffffff" opacity="0.06"/>
  <circle cx="720" cy="470" r="90" fill="#ffffff" opacity="0.05"/>

  {$chip}

  <g {$transform}>
    {$device}
  </g>

  <text x="52" y="470" fill="#ffffff" fill-opacity="0.75" font-family="Segoe UI, Arial, sans-serif" font-size="15" font-weight="600" letter-spacing="3">{$brand}</text>
  {$title}
</svg>
SVG;
    }

    private function specCard(Product $product, array $palette, string $brand, array $nameLines, string $chip): string
    {
        [$from, $to, $accent, $light] = $palette;

        $specs = collect($product->specs ?? [])->take(3);
        $chips = '';
        $x = 52;

        foreach ($specs as $label => $value) {
            $text = $this->escape(Str::limit((string) $value, 22, '…'));
            $width = max(150, mb_strlen($text) * 9 + 36);

            $chips .= sprintf(
                '<g><rect x="%d" y="330" rx="12" width="%d" height="56" fill="#ffffff" fill-opacity="0.14"/>'
                .'<text x="%d" y="352" fill="#ffffff" fill-opacity="0.7" font-family="Segoe UI, Arial, sans-serif" font-size="12">%s</text>'
                .'<text x="%d" y="374" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="15" font-weight="600">%s</text></g>',
                $x,
                $width,
                $x + 18,
                $this->escape((string) $label),
                $x + 18,
                $text
            );

            $x += $width + 12;
        }

        $lines = '';
        $y = 470;
        foreach ($nameLines as $index => $line) {
            $lines .= sprintf(
                '<text x="52" y="%d" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="%d" font-weight="700">%s</text>',
                $y,
                $index === 0 ? 30 : 26,
                $this->escape($line)
            );
            $y += 34;
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="{$this->escape($product->name)}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$from}"/>
      <stop offset="100%" stop-color="{$to}"/>
    </linearGradient>
  </defs>

  <rect width="800" height="600" fill="url(#bg)"/>
  <circle cx="700" cy="120" r="200" fill="#ffffff" opacity="0.07"/>
  <circle cx="90" cy="540" r="180" fill="#ffffff" opacity="0.06"/>

  {$chip}

  <text x="52" y="260" fill="#ffffff" fill-opacity="0.8" font-family="Segoe UI, Arial, sans-serif" font-size="17" font-weight="600" letter-spacing="4">{$brand}</text>

  {$chips}

  {$lines}

  <text x="700" y="540" fill="#ffffff" fill-opacity="0.45" font-family="Segoe UI, Arial, sans-serif" font-size="14">{$this->escape($product->warranty_months.' tháng bảo hành')}</text>
</svg>
SVG;
    }

    private function laptop(int $variant): string
    {
        $tilt = $variant === 2 ? 'transform="rotate(3 400 300)"' : '';

        return <<<SVG
<g filter="url(#shadow)" {$tilt}>
  <rect x="238" y="150" width="324" height="212" rx="16" fill="#0f172a"/>
  <rect x="252" y="164" width="296" height="184" rx="8" fill="url(#screen)"/>
  <rect x="276" y="192" width="126" height="10" rx="5" fill="#ffffff" fill-opacity="0.85"/>
  <rect x="276" y="216" width="210" height="8" rx="4" fill="#ffffff" fill-opacity="0.45"/>
  <rect x="276" y="236" width="170" height="8" rx="4" fill="#ffffff" fill-opacity="0.35"/>
  <rect x="276" y="272" width="92" height="52" rx="8" fill="#ffffff" fill-opacity="0.25"/>
  <rect x="382" y="272" width="92" height="52" rx="8" fill="#ffffff" fill-opacity="0.18"/>
  <rect x="184" y="366" width="432" height="24" rx="12" fill="#e2e8f0"/>
  <rect x="356" y="372" width="88" height="7" rx="4" fill="#94a3b8"/>
</g>
SVG;
    }

    private function phone(int $variant): string
    {
        $tilt = $variant === 2 ? 'transform="rotate(-8 400 300)"' : '';

        return <<<SVG
<g filter="url(#shadow)" {$tilt}>
  <rect x="298" y="62" width="204" height="424" rx="38" fill="#0f172a"/>
  <rect x="310" y="74" width="180" height="400" rx="28" fill="url(#screen)"/>
  <rect x="362" y="86" width="76" height="14" rx="7" fill="#0f172a"/>
  <rect x="332" y="128" width="136" height="96" rx="12" fill="#ffffff" fill-opacity="0.28"/>
  <rect x="332" y="240" width="104" height="9" rx="4" fill="#ffffff" fill-opacity="0.7"/>
  <rect x="332" y="262" width="136" height="8" rx="4" fill="#ffffff" fill-opacity="0.35"/>
  <circle cx="400" cy="452" r="7" fill="#0f172a"/>
</g>
SVG;
    }

    private function tablet(int $variant): string
    {
        $tilt = $variant === 2 ? 'transform="rotate(5 400 300)"' : '';

        return <<<SVG
<g filter="url(#shadow)" {$tilt}>
  <rect x="228" y="88" width="344" height="412" rx="26" fill="#0f172a"/>
  <rect x="242" y="102" width="316" height="384" rx="16" fill="url(#screen)"/>
  <rect x="268" y="132" width="150" height="12" rx="6" fill="#ffffff" fill-opacity="0.8"/>
  <rect x="268" y="160" width="252" height="9" rx="4" fill="#ffffff" fill-opacity="0.4"/>
  <rect x="268" y="182" width="212" height="9" rx="4" fill="#ffffff" fill-opacity="0.3"/>
  <rect x="268" y="218" width="118" height="128" rx="12" fill="#ffffff" fill-opacity="0.24"/>
  <rect x="398" y="218" width="122" height="128" rx="12" fill="#ffffff" fill-opacity="0.16"/>
  <rect x="360" y="458" width="80" height="8" rx="4" fill="#334155"/>
</g>
SVG;
    }

    private function pc(int $variant): string
    {
        $tilt = $variant === 2 ? 'transform="rotate(-4 400 300)"' : '';

        return <<<SVG
<g filter="url(#shadow)" {$tilt}>
  <rect x="176" y="128" width="388" height="238" rx="14" fill="#0f172a"/>
  <rect x="190" y="142" width="360" height="196" rx="8" fill="url(#screen)"/>
  <rect x="214" y="168" width="140" height="11" rx="5" fill="#ffffff" fill-opacity="0.85"/>
  <rect x="214" y="194" width="238" height="8" rx="4" fill="#ffffff" fill-opacity="0.4"/>
  <rect x="214" y="214" width="196" height="8" rx="4" fill="#ffffff" fill-opacity="0.3"/>
  <rect x="214" y="248" width="96" height="58" rx="8" fill="#ffffff" fill-opacity="0.22"/>
  <rect x="322" y="248" width="96" height="58" rx="8" fill="#ffffff" fill-opacity="0.16"/>
  <rect x="346" y="366" width="48" height="34" fill="#cbd5e1"/>
  <rect x="296" y="398" width="148" height="12" rx="6" fill="#e2e8f0"/>
  <rect x="590" y="150" width="96" height="248" rx="12" fill="#0f172a"/>
  <rect x="604" y="170" width="68" height="52" rx="6" fill="#1e293b"/>
  <circle cx="638" cy="248" r="13" fill="#ffffff" fill-opacity="0.3"/>
  <rect x="604" y="282" width="68" height="8" rx="4" fill="#ffffff" fill-opacity="0.25"/>
  <rect x="604" y="300" width="48" height="8" rx="4" fill="#ffffff" fill-opacity="0.18"/>
</g>
SVG;
    }

    private function accessory(int $variant): string
    {
        $tilt = $variant === 2 ? 'transform="rotate(-6 400 300)"' : '';

        return <<<SVG
<g filter="url(#shadow)" {$tilt}>
  <path d="M286 348 v-44 a114 114 0 0 1 228 0 v44" stroke="#0f172a" stroke-width="28" fill="none" stroke-linecap="round"/>
  <rect x="252" y="330" width="64" height="118" rx="28" fill="#0f172a"/>
  <rect x="484" y="330" width="64" height="118" rx="28" fill="#0f172a"/>
  <rect x="266" y="346" width="36" height="86" rx="16" fill="url(#screen)"/>
  <rect x="498" y="346" width="36" height="86" rx="16" fill="url(#screen)"/>
</g>
SVG;
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, int $limit, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if (mb_strlen($candidate) > $limit && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = mb_substr($lines[$maxLines - 1], 0, $limit - 1).'…';
        }

        return $lines ?: ['Sản phẩm'];
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
