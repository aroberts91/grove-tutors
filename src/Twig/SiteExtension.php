<?php

declare(strict_types=1);

namespace App\Twig;

use App\Navigation\SiteNavigation;
use Psr\Clock\ClockInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class SiteExtension
{
    public function __construct(
        private SiteNavigation $navigation,
        private ClockInterface $clock,
    ) {
    }

    #[AsTwigFunction('site_navigation')]
    public function navigation(): SiteNavigation
    {
        return $this->navigation;
    }

    #[AsTwigFunction('current_year')]
    public function currentYear(): string
    {
        return $this->clock->now()->format('Y');
    }
}
