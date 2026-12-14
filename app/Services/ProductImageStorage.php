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

    public const UPLOADS = 'images/products/uploads';

    /**
     * Nhận file upload, chuẩn hoá về WebP (tối đa 1400px) và gắn vào sản phẩm.
     */
    public function storeUploadedFile(UploadedFile $file, Product $product): ProductImage
    {
        $path = $this->encode($file->getRealPath(), $product->slug, self::UPLOADS);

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

    /**
     * Lưu ảnh từ file nguồn thành WebP cố định vào thư mục catalog (tối đa 900px).
     */
    public function storeCatalogWebp(string $source, string $relativeDir, string $fileName, int $maxDim = 900, int $quality = 82): string
    {
        $cleanDir = trim(str_replace('\\', '/', $relativeDir), '/');
        $cleanName = Str::finish(pathinfo($fileName, PATHINFO_FILENAME), '.webp');

        return $this->convertToWebp($source, $cleanDir, $cleanName, $maxDim, $quality);
    }

    private function encode(string $source, string $slug, string $directory = self::DIRECTORY): string
    {
        $name = $slug.'-'.Str::lower(Str::random(8)).'.webp';

        return $this->convertToWebp($source, $directory, $name, 1400, 86);
    }

    private function convertToWebp(string $source, string $relativeDir, string $fileName, int $maxDim, int $quality): string
    {
        $directory = public_path($relativeDir);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw ValidationException::withMessages([
                'images' => 'Không tạo được thư mục lưu ảnh.',
            ]);
        }

        $dimensions = @getimagesize($source);
        if (! $dimensions || max($dimensions[0], $dimensions[1]) > 12000 || $dimensions[0] * $dimensions[1] > 25000000) {
            throw ValidationException::withMessages(['images' => 'Ảnh không hợp lệ hoặc lớn hơn 25 megapixel.']);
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

        if (max($width, $height) > $maxDim) {
            $ratio = $maxDim / max($width, $height);
            $newWidth = max(1, (int) round($width * $ratio));
            $newHeight = max(1, (int) round($height * $ratio));

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            imagedestroy($image);
            $image = $resized;
        }

        $fullPath = $directory.DIRECTORY_SEPARATOR.$fileName;

        $saved = imagewebp($image, $fullPath, $quality);
        imagedestroy($image);
        if (! $saved || ! is_file($fullPath) || ! filesize($fullPath)) {
            throw ValidationException::withMessages(['images' => 'Không lưu được ảnh WebP.']);
        }

        return $relativeDir.'/'.$fileName;
    }
}
