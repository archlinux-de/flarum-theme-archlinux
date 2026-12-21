<?php

namespace ArchLinux\Theme;

use Flarum\Foundation\Config;
use Flarum\Frontend\Document;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Arr;

/**
 * @phpstan-type Links array<string, string>
 * @phpstan-type ThemeConfig array{
 *     home?: string,
 *     navbar?: Links,
 *     navbar_selected?: string,
 *     footer?: Links
 * }
 */
final class ArchLinuxTheme
{
    private const ASSETS_PATH = '/assets/extensions/archlinux-de-theme-archlinux';
    private const THEME_COLOR = '#333';

    public function __construct(private readonly Config $config, private readonly ViewFactory $factory)
    {
    }

    public function __invoke(Document $document): void
    {
        $forumApiDocument = $document->getForumApiDocument();

        $document->meta['theme-color'] = self::THEME_COLOR;

        if (!Arr::get($forumApiDocument, 'data.attributes.faviconUrl')) {
            Arr::set(
                $document->head,
                'favicon',
                '<link rel="icon" href="' . self::ASSETS_PATH . '/archicon.svg" sizes="any" type="image/svg+xml">'
            );
        }

        $config = $this->getConfig();

        $headerHtml = Arr::get($forumApiDocument, 'data.attributes.headerHtml', '') ?? '';
        assert(is_string($headerHtml));
        Arr::set(
            $forumApiDocument,
            'data.attributes.headerHtml',
            $this->createHeader($config) . $headerHtml
        );

        $footerHtml = Arr::get($forumApiDocument, 'data.attributes.footerHtml', '') ?? '';
        assert(is_string($footerHtml));
        Arr::set(
            $forumApiDocument,
            'data.attributes.footerHtml',
            $footerHtml . $this->createFooter($config)
        );

        $document->setForumApiDocument($forumApiDocument);
    }

    /**
     * @param array<string, mixed> $manifest
     * @return array<string, mixed>
     */
    public static function manifest(array $manifest): array
    {
        $manifest['theme_color'] = self::THEME_COLOR;
        $manifest['icons'] ??= [[
            'src' => self::ASSETS_PATH . '/archicon.svg',
            'sizes' => 'any',
            'type' => 'image/svg+xml',
        ]];

        return $manifest;
    }

    /**
     * @return ThemeConfig
     */
    private function getConfig(): array
    {
        $config = $this->config->offsetGet('arch');
        if (!is_array($config)) {
            return [];
        }

        /** @var ThemeConfig $config */
        return $config;
    }

    /**
     * @param ThemeConfig $config
     */
    private function createHeader(array $config): string
    {
        return $this->factory->make(
            'theme-archlinux::header',
            $config
        )->render();
    }

    /**
     * @param ThemeConfig $config
     */
    private function createFooter(array $config): string
    {
        return $this->factory->make(
            'theme-archlinux::footer',
            $config
        )->render();
    }
}
