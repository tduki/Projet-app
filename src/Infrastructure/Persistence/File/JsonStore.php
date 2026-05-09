<?php
declare(strict_types=1);

namespace App\Infrastructure\Persistence\File;

final class JsonStore
{
    public function __construct(private string $path)
    {
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        if (!file_exists($path)) file_put_contents($path, "[]");
    }

    /** @return array<int,array<string,mixed>> */
    public function readAll(): array
    {
        $raw = file_get_contents($this->path) ?: "[]";
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<int,array<string,mixed>> $items */
    public function writeAll(array $items): void
    {
        file_put_contents($this->path, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /** @param array<string,mixed> $row */
    public function upsert(array $row): void
    {
        $items = $this->readAll();
        $id = (string)($row['id'] ?? '');
        $found = false;
        foreach ($items as $i => $item) {
            if (($item['id'] ?? null) === $id) {
                $items[$i] = $row;
                $found = true;
                break;
            }
        }
        if (!$found) $items[] = $row;
        $this->writeAll($items);
    }
}

