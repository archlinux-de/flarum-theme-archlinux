<?php

namespace ArchLinux\Theme\Tests\Unit;

use ArchLinux\Theme\ArchLinuxTheme;
use Flarum\Foundation\Config;
use Flarum\Frontend\Compiler\VersionerInterface;
use Flarum\Frontend\Driver\TitleDriverInterface;
use Flarum\Frontend\Document;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class ArchLinuxThemeTest extends TestCase
{
    public function testRendersDefaultsWithoutArchConfig(): void
    {
        $document = $this->render();
        $attributes = $this->attributes($document);

        $this->assertStringContainsString('class="arch-navbar__brand" href="/"', $attributes['headerHtml']);
        $this->assertStringNotContainsString('arch-navbar-toggle', $attributes['headerHtml']);
        $this->assertSame('', $attributes['footerHtml']);
        $this->assertIsString($document->head['favicon']);
        $this->assertStringContainsString('archicon.svg', $document->head['favicon']);
        $this->assertArrayNotHasKey('manifest', $document->head);
        $this->assertSame('#333', $document->meta['theme-color']);
    }

    public function testRendersLinksAroundExistingContent(): void
    {
        $document = $this->render(
            arch: [
                'home' => 'https://www.archlinux.de/',
                'navbar' => ['Forum' => '/forum', 'A & B' => '/a?x=1&y=2'],
                'navbar_selected' => 'Forum',
                'footer' => ['Impressum' => '/impressum'],
            ],
            attributes: ['headerHtml' => 'header', 'footerHtml' => 'footer', 'faviconUrl' => '/custom.ico'],
            head: ['manifest' => '<link rel="manifest" href="/manifest">']
        );

        $attributes = $this->attributes($document);
        $header = $attributes['headerHtml'];
        $this->assertStringContainsString('href="https://www.archlinux.de/"', $header);
        $this->assertStringContainsString('id="arch-navbar-toggle"', $header);
        $this->assertStringContainsString('href="/forum" aria-current="page"', $header);
        $this->assertSame(1, substr_count($header, 'aria-current="page"'));
        $this->assertStringContainsString('href="/a?x=1&amp;y=2"', $header);
        $this->assertStringContainsString('>A &amp; B</a>', $header);
        $this->assertStringEndsWith('header', $header);
        $this->assertStringStartsWith('footer', $attributes['footerHtml']);
        $this->assertStringContainsString('href="/impressum">Impressum</a>', $attributes['footerHtml']);
        $this->assertSame('/custom.ico', $attributes['faviconUrl']);
        $this->assertSame(['manifest' => '<link rel="manifest" href="/manifest">'], $document->head);
    }

    public function testPreservesFaviconAddedByAnotherExtension(): void
    {
        $head = ['favicon' => '<link rel="icon" href="/custom.ico">'];

        $this->assertSame($head, $this->render(head: $head)->head);

        $head = ['favicon-svg' => '<link rel="icon" href="/custom.svg" type="image/svg+xml">'];
        $this->assertSame($head, $this->render(head: $head)->head);
    }

    public function testManifestUsesArchIconAsFallback(): void
    {
        $manifest = ArchLinuxTheme::manifest(['short_name' => 'Arch Linux Forum', 'display' => 'standalone']);

        $this->assertSame('Arch Linux Forum', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#333', $manifest['theme_color']);
        $this->assertSame([[
            'src' => '/assets/extensions/archlinux-de-theme-archlinux/archicon.svg',
            'sizes' => 'any',
            'type' => 'image/svg+xml',
        ]], $manifest['icons']);
    }

    public function testManifestPreservesConfiguredAppIcons(): void
    {
        $icons = [['src' => '/assets/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png']];

        $this->assertSame($icons, ArchLinuxTheme::manifest(['icons' => $icons])['icons']);
    }

    /**
     * @param array<string, mixed>|null $arch
     * @param array<string, string> $attributes
     * @param array<string, string> $head
     */
    private function render(?array $arch = null, array $attributes = [], array $head = []): Document
    {
        $config = new Config(['url' => 'https://forum.archlinux.de', 'arch' => $arch]);
        $files = new Filesystem();
        $blade = new BladeCompiler($files, __DIR__ . '/../.phpunit.cache/views');
        $engines = new EngineResolver();
        $engines->register('blade', fn () => new CompilerEngine($blade));
        $views = new Factory($engines, new FileViewFinder($files, []), $this->createStub(Dispatcher::class));
        $views->addNamespace('theme-archlinux', __DIR__ . '/../../views');

        $document = new Document(
            $views,
            ['data' => ['attributes' => $attributes]],
            $this->createStub(ServerRequestInterface::class),
            $this->createStub(TitleDriverInterface::class),
            $config,
            $this->createStub(VersionerInterface::class),
            $this->createStub(FilesystemFactory::class)
        );
        $document->head = $head;
        (new ArchLinuxTheme($config, $views))($document);

        return $document;
    }

    /** @return array<array-key, string> */
    private function attributes(Document $document): array
    {
        $data = $document->getForumApiDocument()['data'];
        $this->assertIsArray($data);
        $attributes = $data['attributes'];
        $this->assertIsArray($attributes);
        $this->assertContainsOnlyString($attributes);

        return $attributes;
    }
}
