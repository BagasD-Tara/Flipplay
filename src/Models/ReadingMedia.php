<?php

namespace App\Models;

class ReadingMedia extends Media
{
    private string $author;
    private int $totalChapters;
    private string $publisher;

    public function __construct(
        string $title,
        string $category,
        string $genre,
        int $releaseYear,
        float $rating,
        string $synopsis,
        string $author,
        int $totalChapters,
        string $publisher,
        bool $available = true
    ) {
        parent::__construct($title, $category, $genre, $releaseYear, $rating, $synopsis, $available);
        $this->author = $author;
        $this->totalChapters = $totalChapters > 0 ? $totalChapters : 1;
        $this->publisher = $publisher;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getTotalChapters(): int
    {
        return $this->totalChapters;
    }

    public function getPublisher(): string
    {
        return $this->publisher;
    }

    public function getMediaType(): string
    {
        return "Digital Reading";
    }

    public function getDetailInfo(): string
    {
        return parent::getDetailInfo() . PHP_EOL
            . "Penulis      : {$this->author}" . PHP_EOL
            . "Total Chapter: {$this->totalChapters} chapter" . PHP_EOL
            . "Penerbit     : {$this->publisher}";
    }

    public function accessContent(): string
    {
        if (!$this->isAvailable()) {
            return "Maaf, '{$this->title}' saat ini belum tersedia untuk dibaca.";
        }

        return "Membuka digital reader {$this->category} '{$this->title}' karya {$this->author} ({$this->totalChapters} chapter) - Penerbit: {$this->publisher}.";
    }
}

