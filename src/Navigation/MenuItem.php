<?php

declare(strict_types=1);

namespace App\Navigation;

final readonly class MenuItem
{
    /**
     * @param list<MenuItem> $children
     */
    public function __construct(
        public string $label,
        public string $path,
        public array $children = [],
    ) {
    }

    public function isCurrent(string $requestPath): bool
    {
        return $this->path === $requestPath;
    }

    /**
     * True when the request is this item's page or any page below it, so a parent stays highlighted on its sub-pages.
     */
    public function isInSection(string $requestPath): bool
    {
        if ($this->isCurrent($requestPath)) {
            return true;
        }

        foreach ($this->children as $child) {
            if ($child->isInSection($requestPath)) {
                return true;
            }
        }

        return '/' !== $this->path && str_starts_with($requestPath, $this->path . '/');
    }
}
