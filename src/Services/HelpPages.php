<?php

namespace BlueprintManager\Services;

/**
 * Who each card in Help is for.
 *
 * What doesn't concern the reader is left out of the page, not hidden in it, so
 * the search can't find it and the source doesn't show it. A page leaves the
 * menu once none of its cards are left. This is for readability, not security:
 * the pages Help writes about check their own permissions.
 */
class HelpPages
{
    /**
     * Audience => the abilities that put a reader in it, any one of them. Each
     * also takes the people above it, who answer the others' questions.
     */
    private const AUDIENCES = [
        'everyone' => [],
        'member' => ['blueprint-manager.request', 'blueprint-manager.stock'],
        'viewer' => ['blueprint-manager.stock'],
        'handler' => ['blueprint-manager.handle', 'blueprint-manager.settings'],
        'programme' => ['blueprint-manager.programmes'],
        'admin' => ['blueprint-manager.settings'],
        'seat-admin' => ['global.superuser'],
    ];

    /** Page => its cards and who each is for, in the order of the menu. */
    public const PAGES = [
        'overview' => [
            'about' => 'everyone',
            'version' => 'admin',
            'welcome' => 'everyone',
            'quick-start' => 'admin',
            'links' => 'everyone',
        ],
        'getting-started' => [
            'setup' => 'admin',
            'handling' => 'handler',
        ],
        'features' => ['list' => 'everyone'],
        'plugins' => ['list' => 'admin'],
        'library' => [
            'guide' => 'everyone',
            'organizing' => 'admin',
        ],
        'requests' => [
            'asking' => 'member',
            'handling' => 'handler',
            'notifications' => 'admin',
        ],
        'programmes' => [
            'setup' => 'programme',
            'shop' => 'programme',
            'prices' => 'handler',
            'people' => 'programme',
        ],
        'stock' => ['guide' => 'viewer'],
        'statistics' => ['guide' => 'handler'],
        'settings' => ['guide' => 'admin'],
        'permissions' => ['guide' => 'admin'],
        'faq' => ['list' => 'everyone'],
        'troubleshooting' => ['guide' => 'admin'],
        'diagnostics' => ['guide' => 'seat-admin'],
    ];

    /** Question number in the language file => who asks it. */
    public const FAQ = [
        1 => 'everyone',
        2 => 'everyone',
        3 => 'admin',
        4 => 'admin',
        5 => 'member',
        6 => 'admin',
        7 => 'admin',
        8 => 'member',
        9 => 'member',
        10 => 'handler',
        11 => 'everyone',
        12 => 'viewer',
        13 => 'admin',
    ];

    private array $in = [];

    public function __construct(private $user)
    {
    }

    /** Whether the reader belongs to an audience. */
    public function isFor(string $audience): bool
    {
        return $this->in[$audience] ??= $this->belongs($audience);
    }

    /** Whether the reader gets a card, named "page.card". */
    public function shows(string $card): bool
    {
        [$page, $name] = explode('.', $card, 2);
        $audience = self::PAGES[$page][$name] ?? null;

        return $audience !== null && $this->isFor($audience);
    }

    /** Whether any card of a page is left for the reader. */
    public function hasPage(string $page): bool
    {
        foreach (self::PAGES[$page] ?? [] as $audience) {
            if ($this->isFor($audience)) {
                return true;
            }
        }

        return false;
    }

    /** @return int[] The questions the reader gets. */
    public function questions(): array
    {
        return array_keys(array_filter(self::FAQ, fn ($audience) => $this->isFor($audience)));
    }

    private function belongs(string $audience): bool
    {
        // A name that isn't in the list belongs to nobody, so a slip hides a
        // card instead of showing it to everyone.
        if (!isset(self::AUDIENCES[$audience])) {
            return false;
        }

        if (self::AUDIENCES[$audience] === []) {
            return true;
        }

        foreach (self::AUDIENCES[$audience] as $ability) {
            if ($this->user && $this->user->can($ability)) {
                return true;
            }
        }

        return false;
    }
}
