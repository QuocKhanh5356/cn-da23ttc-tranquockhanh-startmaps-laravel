<?php

namespace App\Models\Concerns;

/**
 * Cho phép Model sử dụng tên cột tiếng Việt thật trong MySQL
 * trong khi vẫn tương thích mượt mà với các thuộc tính/Blade/API cũ.
 */
trait HasVietnameseColumns
{
    protected function resolveColumnAlias(string $key): string
    {
        return static::COLUMN_ALIASES[$key] ?? $key;
    }

    public function getAttribute($key)
    {
        $resolved = $this->resolveColumnAlias((string) $key);

        return parent::getAttribute($resolved);
    }

    public function setAttribute($key, $value)
    {
        $resolved = $this->resolveColumnAlias((string) $key);

        return parent::setAttribute($resolved, $value);
    }

    public function fill(array $attributes)
    {
        $mapped = [];
        foreach ($attributes as $key => $value) {
            $mapped[$this->resolveColumnAlias((string) $key)] = $value;
        }

        return parent::fill($mapped);
    }

    public function __isset($key)
    {
        $resolved = $this->resolveColumnAlias((string) $key);

        return parent::__isset($resolved);
    }

    public function __unset($key)
    {
        $resolved = $this->resolveColumnAlias((string) $key);

        parent::__unset($resolved);
    }
}
