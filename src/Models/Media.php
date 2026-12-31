<?php

namespace App\Models;

class Media
{
    protected string $title;
    protected string $category;
    protected string $genre;
    protected int $releaseYear;
    protected string $synopsis;
    private float $rating = 0.0;
    private bool $available;

    public function __construct(
        string $title,
        string $category,
        string $genre,
        int $releaseYear,
        float $rating,
        string $synopsis,
        bool $available = true
    ) {
        $this->title = $title;
        $this->category = $category;
        $this->genre = $genre;
        $this->releaseYear = $releaseYear;
        $this->synopsis = $synopsis;
        $this->available = $available;
        $this->setRating($rating);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    public function getSynopsis(): string
    {
        return $this->synopsis;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    public function setRating(float $rating): void
    {
        if ($rating >= 0.0 && $rating <= 10.0) {
            $this->rating = $rating;
        }
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function setAvailable(bool $available): void
    {
        $this->available = $available;
    }

    public function getMediaType(): string
    {
        return "Media";
    }

    public function getSummary(): string
    {
        $status = $this->available ? "Tersedia" : "Belum Tersedia";
        return "[{$this->getMediaType()} - {$this->category}] {$this->title} ({$this->releaseYear}) | Rating: {$this->rating}/10 | Status: {$status}";
    }

    public function getDetailInfo(): string
    {
        $status = $this->available ? "Tersedia" : "Belum Tersedia";
        return "Judul        : {$this->title}" . PHP_EOL
            . "Layanan      : {$this->getMediaType()}" . PHP_EOL
            . "Kategori     : {$this->category}" . PHP_EOL
            . "Genre        : {$this->genre}" . PHP_EOL
            . "Tahun Rilis  : {$this->releaseYear}" . PHP_EOL
            . "Rating       : {$this->rating}/10" . PHP_EOL
            . "Status       : {$status}" . PHP_EOL
            . "Sinopsis     : {$this->synopsis}";
    }

    public function accessContent(): string
    {
        return "Mengakses konten '{$this->title}' di FlipPlay...";
    }
}

