<?php

namespace App\Services;

use App\Models\Media;

class FlipPlayLibrary
{
    private string $platformName;
    private array $mediaList = [];

    public function __construct(string $platformName = 'FlipPlay')
    {
        $this->platformName = $platformName;
    }

    public function getPlatformName(): string
    {
        return $this->platformName;
    }

    public function addMedia(Media $media): void
    {
        $this->mediaList[] = $media;
    }

    public function getAllMedia(): array
    {
        return $this->mediaList;
    }

    public function getAvailableMedia(): array
    {
        $available = array_filter(
            $this->mediaList,
            fn (Media $media): bool => $media->isAvailable()
        );

        return array_values($available);
    }

    public function listAvailableMedia(): void
    {
        $availableMedia = $this->getAvailableMedia();

        if (count($availableMedia) === 0) {
            echo "Belum ada media yang tersedia di library {$this->platformName}." . PHP_EOL;
            return;
        }

        foreach ($availableMedia as $index => $media) {
            $no = $index + 1;
            echo "  {$no}. " . $media->getSummary() . PHP_EOL;
        }
    }

    public function listAllMedia(): void
    {
        if (count($this->mediaList) === 0) {
            echo "Library {$this->platformName} masih kosong." . PHP_EOL;
            return;
        }

        foreach ($this->mediaList as $index => $media) {
            $no = $index + 1;
            echo "  {$no}. " . $media->getSummary() . PHP_EOL;
        }
    }

    public function searchByTitle(string $keyword): array
    {
        $results = array_filter(
            $this->mediaList,
            fn (Media $media): bool => stripos($media->getTitle(), $keyword) !== false
        );

        return array_values($results);
    }

    public function findByTitle(string $title): ?Media
    {
        foreach ($this->mediaList as $media) {
            if (strcasecmp($media->getTitle(), $title) === 0) {
                return $media;
            }
        }

        return null;
    }

    public function filterByCategory(string $category): array
    {
        $results = array_filter(
            $this->mediaList,
            fn (Media $media): bool => strcasecmp($media->getCategory(), $category) === 0
        );

        return array_values($results);
    }

    public function showMediaDetail(string $title): void
    {
        $media = $this->findByTitle($title);

        if ($media === null) {
            echo "Media dengan judul '{$title}' tidak ditemukan di library." . PHP_EOL;
            return;
        }

        echo $media->getDetailInfo() . PHP_EOL;
    }
}

