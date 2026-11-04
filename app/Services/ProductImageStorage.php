<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductImageStorage
{
    public const DIRECTORY = 'images/products/real';

    /**
     * Nhận file upload, chuẩn hoá về WebP (tối đa 1400px) và gắn vào sản phẩm.
     */
    public function storeUploadedFile(UploadedFile $file, Product $product): ProductImage
    {
        $path = $this->encode($file->getRealPath(), $product->slug);

        return $this->attach($product, $path);
    }

    /**
     * Nhập ảnh từ một file có sẵn trên máy (dùng cho import hàng loạt).
     */
    public function importFile(string $absolutePath, Product $product): ProductImage
    {
        $path = $this->encode($absolutePath, $product->slug);

        return $this->attach($product, $path);
    }

    public function attach(Product $product, string $path): ProductImage
    {
        $image = $product->images()->create([
            'path' => $path,
            'sort_order' => ((int) $product->images()->max('sort_order')) + 1,
        ]);

        if (! $product->thumbnail || str_ends_with((string) $product->thumbnail, '.svg')) {
            $product->forceFill(['thumbnail' => $path])->save();
        }

        return $image;
    }

    public function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'images/products/')) {
            return;
        }

        $full = public_path($path);

        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Xoá ảnh minh hoạ SVG do seeder sinh ra, giữ lại ảnh thật đã upload.
     */
    public function removePlaceholders(Product $product): void
    {
        foreach ($product->images()->get() as $image) {
            if (str_ends_with($image->path, '.svg')) {
                $this->delete($image->path);
                $image->delete();
            }
        }

        if ($product->thumbnail && str_ends_with($product->thumbnail, '.svg')) {
            $product->forceFill(['thumbnail' => null])->save();
        }
    }

    public function removeAll(Product $product): void
    {
        foreach ($product->images()->get() as $image) {
            $this->delete($image->path);
            $image->delete();
        }

        if ($product->thumbnail) {
            $this->delete($product->thumbnail);
            $product->forceFill(['thumbnail' => null])->save();
        }
    }

    private function encode(string $source, string $slug): string
    {
        $directory = public_path(self::DIRECTORY);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw ValidationException::withMessages([
                'images' => 'Không tạo được thư mục lưu ảnh.',
            ]);
        }

        $data = @file_get_contents($source);
        $image = $data !== false ? @imagecreatefromstring($data) : false;

        if (! $image) {
            throw ValidationException::withMessages([
                'images' => 'File ảnh không hợp lệ hoặc định dạng chưa được hỗ trợ.',
            ]);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if (! imageistruecolor($image)) {
            $trueColor = imagecreatetruecolor($width, $height);
            imagealphablending($trueColor, false);
            imagesavealpha($trueColor, true);
            imagecopy($trueColor, $image, 0, 0, 0, 0, $width, $height);
            imagedestroy($image);
            $image = $trueColor;
        }

        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000) {
            imagedestroy($image);

            throw ValidationException::withMessages([
                'images' => 'Kích thước ảnh không hợp lệ (tối đa 12000px).',
            ]);
        }

        $max = 1400;

        if (max($width, $height) > $max) {
            $ratio = $max / max($width, $height);
            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            imagedestroy($image);
            $image = $resized;
        }

        $name = $slug.'-'.Str::lower(Str::random(8)).'.webp';
        $fullPath = $directory.DIRECTORY_SEPARATOR.$name;

        imagewebp($image, $fullPath, 86);
        imagedestroy($image);

        return self::DIRECTORY.'/'.$name;
    }
}
