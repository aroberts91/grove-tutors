<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

final class SiteLayoutTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function testMainNavigationKeepsTheLegacyMenuAndUrls(): void
    {
        $client  = self::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame(
            [
                ['Home', '/'],
                ['Tuition', '/tuition'],
                ['Tuition', '/tuition'],
                ['FAQ', '/tuition/client-faq'],
                ['Fees', '/tuition/fees'],
                ['Testimonials', '/testimonials'],
                ['Tutors', '/tutors'],
                ['Tutors', '/tutors'],
                ['Tutor Testimonials', '/tutors/tutor-testimonials'],
                ['Tutor Registration FAQ', '/tutors/tutor-registration-faq'],
                ['Request a Tutor', '/contact'],
                ['Become a Tutor', '/tutor-registration'],
                ['Tutor Zone', '/tutor-login'],
            ],
            $this->links($crawler->filter('nav[aria-label="Main"] a')),
        );
    }

    public function testCurrentPageIsMarkedInTheMainNavigation(): void
    {
        $client  = self::createClient();
        $crawler = $client->request('GET', '/');

        $current = $crawler->filter('nav[aria-label="Main"] a[aria-current="page"]');

        self::assertCount(1, $current);
        self::assertSame('Home', trim($current->text()));
    }

    public function testPageTitleFollowsThePageNameDashSiteNamePattern(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertPageTitleSame('Home - Grove Tutors');
    }

    public function testFooterShowsCompanyDetailsLegalLinksAndTheCurrentYear(): void
    {
        self::mockTime('2031-03-01 12:00:00');
        $client  = self::createClient();
        $crawler = $client->request('GET', '/');

        $footer = $crawler->filter('footer');

        self::assertStringContainsString('Copyright © 2031 Lightwell Education Limited', $footer->text());
        self::assertStringContainsString('15 Teddington Business Park', $footer->text());
        self::assertStringContainsString('TW11 9BQ', $footer->text());
        self::assertSame(
            [
                ['Blog', '/blog'],
                ['Client Terms & Conditions', '/images/Documents/Client_Terms.pdf'],
                ['Privacy Policy', '/images/Documents/Privacy_Policy.pdf'],
                ['Site Map', '/sitemap.xml'],
            ],
            $this->links($footer->filter('nav[aria-label="Footer"] a')),
        );
        self::assertSame(
            [
                'https://www.facebook.com/GroveTutors/',
                'https://twitter.com/grovetutors',
                'https://instagram.com/GroveTutors',
            ],
            $footer->filter('nav[aria-label="Social media"] a')->each(static fn (Crawler $link): string => (string)$link->attr('href')),
        );
    }

    public function testUnknownUrlShowsANotFoundPageInsideTheSiteLayout(): void
    {
        $client = self::createClient(['debug' => false]);
        $client->request('GET', '/no-such-page');

        self::assertResponseStatusCodeSame(404);
        self::assertPageTitleSame('Page not found - Grove Tutors');
        self::assertSelectorExists('nav[aria-label="Main"]');
        self::assertSelectorExists('main a[href="/"]');
    }

    /**
     * @return list<array{string, string}>
     */
    private function links(Crawler $links): array
    {
        return $links->each(static fn (Crawler $link): array => [trim($link->text()), (string)$link->attr('href')]);
    }
}
