<?php

namespace App\Models;

class VideoMedia extends Media
{
    private int $totalEpisodes;
    private int $durationMinutes;
    private string $studio;

    public function __construct(
        string $title,
        string $category,
        string $genre,
        int $releaseYear,
        float $rating,
        string $synopsis,
        int $totalEpisodes,
        int $durationMinutes,
        string $studio,
        bool $available = true
    ) {
        parent::__construct($title, $category, $genre, $releaseYear, $rating, $synopsis, $available);
        $this->totalEpisodes = $totalEpisodes > 0 ? $totalEpisodes : 1;
        $this->durationMinutes = $durationMinutes > 0 ? $durationMinutes : 1;
        $this->studio = $studio;
    }

    public function getTotalEpisodes(): int
    {
        return $this->totalEpisodes;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function getStudio(): string
    {
        return $this->studio;
    }

    public function getMediaType(): string
    {
        return "Streaming Video";
    }

    public function getDetailInfo(): string
    {
        return parent::getDetailInfo() . PHP_EOL
            . "Total Episode: {$this->totalEpisodes} episode" . PHP_EOL
            . "Durasi       : {$this->durationMinutes} menit/episode" . PHP_EOL
            . "Studio       : {$this->studio}";
    }

    public function accessContent(): string
    {
        if (!$this->isAvailable()) {
            return "Maaf, '{$this->title}' saat ini belum tersedia untuk streaming.";
        }

        return "Memutar streaming {$this->category} '{$this->title}' ({$this->totalEpisodes} eps, {$this->durationMinutes} menit/eps) - Studio: {$this->studio}.";
    }
}

