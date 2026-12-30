<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Cache\InvalidArgumentException;

class MarkdownHelper
{
    public function __construct(
        private readonly CacheItemPoolInterface $cache,
        private readonly MarkdownParser $markdown
    ) {
    }

    public function parse(string $source): string
    {
        try {
            $item = $this->cache->getItem('markdown_'.md5($source));
            $html = $item->isHit() ? $item->get() : null;
            if (!is_string($html)) {
                $html = $this->markdown->transform($source);
                $this->cache->save($item->set($html));
            }

            return $html;
        } catch (InvalidArgumentException $invalidArgumentException) {
            return $invalidArgumentException->getMessage();
        }
    }
}
