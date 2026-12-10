<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * Public site menus. Paths are the legacy Joomla URLs, kept so that search engine links and bookmarks keep working.
 */
final readonly class SiteNavigation
{
    /**
     * @return list<MenuItem>
     */
    public function main(): array
    {
        return [
            new MenuItem('Home', '/'),
            new MenuItem('Tuition', '/tuition', [
                new MenuItem('Tuition', '/tuition'),
                new MenuItem('FAQ', '/tuition/client-faq'),
                new MenuItem('Fees', '/tuition/fees'),
            ]),
            new MenuItem('Testimonials', '/testimonials'),
            new MenuItem('Tutors', '/tutors', [
                new MenuItem('Tutors', '/tutors'),
                new MenuItem('Tutor Testimonials', '/tutors/tutor-testimonials'),
                new MenuItem('Tutor Registration FAQ', '/tutors/tutor-registration-faq'),
            ]),
        ];
    }

    /**
     * @return list<MenuItem>
     */
    public function callsToAction(): array
    {
        return [
            new MenuItem('Request a Tutor', '/contact'),
            new MenuItem('Become a Tutor', '/tutor-registration'),
        ];
    }

    public function tutorZone(): MenuItem
    {
        return new MenuItem('Tutor Zone', '/tutor-login');
    }

    /**
     * @return list<MenuItem>
     */
    public function footer(): array
    {
        return [
            new MenuItem('Blog', '/blog'),
            new MenuItem('Client Terms & Conditions', '/images/Documents/Client_Terms.pdf'),
            new MenuItem('Privacy Policy', '/images/Documents/Privacy_Policy.pdf'),
            new MenuItem('Site Map', '/sitemap.xml'),
        ];
    }

    /**
     * @return list<array{name: string, url: string, icon: string}>
     */
    public function socialMedia(): array
    {
        return [
            ['name' => 'Facebook', 'url' => 'https://www.facebook.com/GroveTutors/', 'icon' => 'Facebook'],
            ['name' => 'Twitter', 'url' => 'https://twitter.com/grovetutors', 'icon' => 'Twitter'],
            ['name' => 'Instagram', 'url' => 'https://instagram.com/GroveTutors', 'icon' => 'Instagram'],
        ];
    }
}
