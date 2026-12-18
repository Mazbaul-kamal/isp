<?php

namespace App\Modules\Network\Data;

final readonly class RouterInfo
{
    public function __construct(
        public string $identity,
        public string $version = '',
        public string $board = '',
        public string $uptime = '',
        public ?int $cpuLoad = null,
        public ?int $freeMemory = null,
        public ?int $totalMemory = null,
    ) {}

    public function memoryUsedPercent(): ?int
    {
        if (! $this->totalMemory || $this->freeMemory === null) {
            return null;
        }

        return (int) round(($this->totalMemory - $this->freeMemory) / $this->totalMemory * 100);
    }
}
