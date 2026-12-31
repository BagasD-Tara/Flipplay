<?php

namespace App\Models;

class User
{
    private string $name;
    private string $username;
    private string $subscriptionPlan = 'Free';
    private array $collection = [];

    public function __construct(
        string $name,
        string $username,
        string $subscriptionPlan = 'Free'
    ) {
        $this->name = $name;
        $this->username = $username;
        $this->setSubscriptionPlan($subscriptionPlan);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getSubscriptionPlan(): string
    {
        return $this->subscriptionPlan;
    }

    public function setSubscriptionPlan(string $plan): void
    {
        if ($plan === 'Free' || $plan === 'Premium') {
            $this->subscriptionPlan = $plan;
        }
    }

    public function addToCollection(Media $media): bool
    {
        if (!$media->isAvailable()) {
            return false;
        }

        foreach ($this->collection as $item) {
            if (strcasecmp($item->getTitle(), $media->getTitle()) === 0) {
                return false;
            }
        }

        $this->collection[] = $media;
        return true;
    }

    public function removeFromCollection(string $title): bool
    {
        foreach ($this->collection as $index => $item) {
            if (strcasecmp($item->getTitle(), $title) === 0) {
                unset($this->collection[$index]);
                $this->collection = array_values($this->collection);
                return true;
            }
        }

        return false;
    }

    public function getCollection(): array
    {
        return $this->collection;
    }

    public function showCollection(): void
    {
        echo "Pengguna : {$this->name} (@{$this->username}) [{$this->subscriptionPlan}]" . PHP_EOL;

        if (count($this->collection) === 0) {
            echo "Koleksi media masih kosong." . PHP_EOL;
            return;
        }

        echo "Total Koleksi: " . count($this->collection) . " media" . PHP_EOL;
        foreach ($this->collection as $index => $media) {
            $no = $index + 1;
            echo "  {$no}. " . $media->getSummary() . PHP_EOL;
        }
    }
}

