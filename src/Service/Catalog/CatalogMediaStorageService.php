<?php

namespace App\Service\Catalog;

use App\Entity\Catalog\CatalogItem;
use App\Entity\Catalog\CatalogMedia;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class CatalogMediaStorageService
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
    private const DOCUMENT_EXTENSIONS = ['pdf'];
    private const VIDEO_EXTENSIONS = ['mp4'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly string $uploadDir,
    ) {}

    public function storeMedia(CatalogItem $item, UploadedFile $file, string $type = CatalogMedia::TYPE_IMAGE): CatalogMedia
    {
        $this->assertValidUpload($file, $type);

        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin'));
        $safeOriginal = $this->sanitizeFilename($file->getClientOriginalName());
        $safeStored = uniqid('catalog_', true) . '.' . $extension;

        $tenantId = $item->getTenant()?->getId()->toRfc4122() ?? 'unknown';
        $itemId = (string) ($item->getId() ?? 'new');
        $subDir = 'catalog/' . $tenantId . '/' . $itemId;

        $targetDir = rtrim($this->uploadDir, '/') . '/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Upload directory could not be created.');
        }

        $file->move($targetDir, $safeStored);

        $media = new CatalogMedia();
        $media->setTenant($item->getTenant());
        $media->setCatalogItem($item);
        $media->setType($type);
        $media->setOriginalFilename($safeOriginal);
        $media->setStoredFilename($safeStored);
        $media->setStoragePath($subDir . '/' . $safeStored);
        $media->setMimeType($file->getMimeType());
        $media->setFileSize($file->getSize() ?: null);
        $media->setPublicUrl($this->getPublicUrl($media));

        $this->em->persist($media);
        $this->em->flush();

        return $media;
    }

    public function deleteMedia(CatalogMedia $media): void
    {
        $fullPath = rtrim($this->uploadDir, '/') . '/' . ltrim($media->getStoragePath(), '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        $this->em->remove($media);
        $this->em->flush();
    }

    public function getPublicUrl(CatalogMedia $media): ?string
    {
        return null;
    }

    private function assertValidUpload(UploadedFile $file, string $type): void
    {
        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: ''));
        $size = (int) ($file->getSize() ?? 0);

        if ($type === CatalogMedia::TYPE_IMAGE) {
            if (!in_array($extension, self::IMAGE_EXTENSIONS, true)) {
                throw new \InvalidArgumentException('Unsupported image format.');
            }
            if ($size > 10 * 1024 * 1024) {
                throw new \InvalidArgumentException('Image exceeds max size of 10 MB.');
            }
            return;
        }

        if (in_array($type, [CatalogMedia::TYPE_PDF, CatalogMedia::TYPE_DOCUMENT, CatalogMedia::TYPE_MANUAL, CatalogMedia::TYPE_CERTIFICATE], true)) {
            if (!in_array($extension, self::DOCUMENT_EXTENSIONS, true)) {
                throw new \InvalidArgumentException('Unsupported document format.');
            }
            if ($size > 25 * 1024 * 1024) {
                throw new \InvalidArgumentException('Document exceeds max size of 25 MB.');
            }
            return;
        }

        if ($type === CatalogMedia::TYPE_VIDEO) {
            if (!in_array($extension, self::VIDEO_EXTENSIONS, true)) {
                throw new \InvalidArgumentException('Unsupported video format.');
            }
            if ($size > 250 * 1024 * 1024) {
                throw new \InvalidArgumentException('Video exceeds max size of 250 MB.');
            }
        }
    }

    private function sanitizeFilename(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?? 'file';
        return trim($name, '._-') ?: 'file';
    }
}
