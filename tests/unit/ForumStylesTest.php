<?php

namespace ArchLinux\Theme\Tests\Unit;

use Less_Parser;
use PHPUnit\Framework\TestCase;

final class ForumStylesTest extends TestCase
{
    public function testCompilesBothColorSchemesWithFlarum(): void
    {
        $root = dirname(__DIR__, 2);
        $core = $root . '/vendor/flarum/core/less';
        $parser = new Less_Parser([
            'compress' => true,
            'strictMath' => false,
            'import_dirs' => [$root . '/vendor/flarum/font-awesome/css/' => ''],
        ]);
        $parser->parseFile($core . '/common/variables.less');
        $parser->parseFile($core . '/common/mixins.less');
        $parser->parse('@fa-bundled-fonts: true; @config-primary-color: #08c; @config-secondary-color: #333;');
        $parser->parseFile($core . '/forum.less');
        $parser->parseFile($root . '/less/forum.less');

        $css = $parser->getCss();
        $this->assertMatchesRegularExpression('/\[data-theme\^=light\][^{]*\{[^}]*--body-bg:#f6f9fc;/', $css);
        $this->assertMatchesRegularExpression('/\[data-theme\^=dark\][^{]*\{[^}]*--body-bg:#212529;/', $css);
    }
}
