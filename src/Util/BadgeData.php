<?php

declare(strict_types=1);

namespace App\Util;

class BadgeData
{
    /**
     * @param array<string, string> $data
     */
    public function __construct(array $data = [])
    {
        if (isset($data['code'])) {
            $this->code = $data['code'];
        }

        if (isset($data['title'])) {
            $this->title = $data['title'];
        }

        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
    }

    public string $code;

    public string $title;

    public string $description;
}
