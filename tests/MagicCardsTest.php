<?php

namespace Xepress\Tests;

use Xepress\Plugin\Http;

/**
 * The plugin, installed into an xepress test site as a site owner would (its .zip uploaded, then switched on), with
 * Scryfall replaced by a fake. Runs inside an xepress checkout: php tests/run.php /path/to/xepress
 */
final class MagicCardsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->Install();
        $this->Boot();
    }

    protected function tearDown(): void
    {
        Http::$transport = null;
        \Xepress\Theme\Themes::Remove(dirname(__DIR__) . '/build/plugins/magic-cards');
        parent::tearDown();
        // Themes were rebuilt with the plugin's components: rebuild them as they were.
        (new \Xepress\Theme\Themes(new \Xepress\Config(dirname(__DIR__), [], sys_get_temp_dir())))->BuildAll();
    }

    /** This repository as a .zip (what GitHub's Download ZIP gives), uploaded in Admin → Plugins and switched on. */
    private function InstallThisPlugin(): void
    {
        $root = (string)getenv('XEPRESS_MTG');
        $files = [];
        $walk = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($walk as $file)
        {
            $path = substr($file->getPathname(), strlen($root) + 1);
            if (!str_starts_with($path, '.') && !str_starts_with($path, 'tests/'))
                $files["xepress-mtg-main/$path"] = (string)file_get_contents($file->getPathname());
        }
        $this->PostFile('/admin/plugins/upload', 'xepress-mtg-main.zip', $this->Zip($files));
        $flash = $this->session->TakeFlash();
        $this->assertSame('success', $flash['type'] ?? null, json_encode($flash));
        $this->Post('/admin/plugins/magic-cards/enable');
        $flash = $this->session->TakeFlash();
        $this->assertSame('success', $flash['type'] ?? null, json_encode($flash));
        $this->Boot();
    }

    public function testTheMagicPlugin(): void
    {
        $card = fn(string $name, string $set, string $number, string $type, string $mana, string $text, string $usd) => [
            'object' => 'card', 'name' => $name, 'scryfall_uri' => "https://scryfall.com/card/$set/$number/x?utm_source=api",
            'type_line' => $type, 'mana_cost' => $mana, 'oracle_text' => $text, 'set' => $set, 'set_name' => strtoupper($set) . ' Set',
            'collector_number' => $number, 'rarity' => 'common', 'artist' => 'An Artist', 'prices' => ['usd' => $usd, 'eur' => '0.50'],
            'image_uris' => ['normal' => "https://cards.scryfall.io/normal/front/a/b/$number.jpg?1", 'large' => "https://cards.scryfall.io/large/front/a/b/$number.jpg?1"],
        ];
        $bolt = $card('Lightning Bolt', 'lea', '161', 'Instant', '{R}', 'Lightning Bolt deals 3 damage to any target.', '1.00');
        $mountain = $card('Mountain', 'lea', '292', 'Basic Land — Mountain', '', '({T}: Add {R}.)', '0.10');
        $calls = [];
        Http::$transport = function (string $method, string $url) use (&$calls, $bolt, $mountain) {
            $calls[] = "$method $url";
            $q = urldecode((string)parse_url($url, PHP_URL_QUERY));
            $list = fn(array $cards) => ['status' => 200, 'body' => json_encode(['object' => 'list', 'data' => $cards, 'total_cards' => count($cards), 'has_more' => false]), 'headers' => []];
            $none = ['status' => 404, 'body' => json_encode(['object' => 'error', 'details' => 'No cards found']), 'headers' => []];
            if (str_contains($url, '/cards/autocomplete'))
                return ['status' => 200, 'body' => json_encode(['data' => ['Lightning Bolt', 'Lightning Helix']]), 'headers' => []];
            if (str_contains($url, '/cards/search'))
            {
                $cards = [];
                if (str_contains($q, '!"Lightning Bolt"') || str_contains($q, 'q=bolt'))
                    $cards[] = $bolt;
                if (str_contains($q, '!"Mountain"'))
                    $cards[] = $mountain;
                return $cards ? $list($cards) : $none;
            }
            if (str_contains($url, '/cards/named?fuzzy=Lightnig'))
                return ['status' => 200, 'body' => json_encode($bolt), 'headers' => []];
            if (str_contains($url, '/cards/lea/161'))
                return ['status' => 200, 'body' => json_encode($bolt), 'headers' => []];
            return $none;
        };

        $this->InstallThisPlugin();

        $cardConfig = htmlspecialchars(json_encode(['name' => 'Lightning Bolt', 'show' => 'full', 'price' => true]));
        $deckConfig = htmlspecialchars(json_encode(['title' => 'Burn', 'list' => "4 Lightning Bolt\n4x Lightnig Bolt\n20 Mountain\n\nSideboard\n2 Notacard", 'display' => 'list', 'group' => true, 'price' => true]));
        $this->Write('Burn', '<p>Cast [[Lightning Bolt]] or [[Lightning Bolt|lea|the Bolt]]. <code>[[Not a link]]</code></p>'
            . '<figure class="xp-embed" data-embed="magic-cards/card" data-config="' . $cardConfig . '"></figure>'
            . '<figure class="xp-embed" data-embed="magic-cards/deck" data-config="' . $deckConfig . '"></figure>');
        $html = $this->Get('/article/burn')->body;

        // [[Card name]] links, not inside code.
        $this->assertStringContainsString('<a class="mtg-card" href="https://scryfall.com/search?q=%21%22Lightning%20Bolt%22" target="_blank" rel="noopener noreferrer">Lightning Bolt</a>', $html);
        $this->assertStringContainsString('set%3Alea" target="_blank" rel="noopener noreferrer">the Bolt</a>', $html);
        $this->assertStringContainsString('<code>[[Not a link]]</code>', $html);
        // The card: its picture (from Scryfall's picture server only), text with mana symbols, price.
        $this->assertStringContainsString('https://cards.scryfall.io/normal/front/a/b/161.jpg?1', $html);
        $this->assertStringContainsString('Lightning Bolt deals 3 damage to any target.', $html);
        $this->assertStringContainsString('card-symbols/R.svg', $html);
        $this->assertStringContainsString('$1.00', $html);
        // The decklist: grouped by type, a typo found by a fuzzy lookup, the unknown card listed, the total.
        $this->assertStringContainsString('Instants <span>8</span>', $html);
        $this->assertStringContainsString('Lands <span>20</span>', $html);
        $this->assertStringContainsString('Not found on Scryfall: Notacard', $html);
        $this->assertStringContainsString('28 cards', $html);
        $this->assertStringContainsString('$10.00', $html);
        // Everything is cached: showing it again asks Scryfall nothing.
        $asked = count($calls);
        $this->Get('/article/burn');
        $this->assertSame($asked, count($calls));

        // For the hover pictures and the editor's card button.
        $preview = json_decode($this->Get('/p/magic-cards/card', ['href' => 'https://scryfall.com/card/lea/161/lightning-bolt', 'name' => 'x'])->body, true);
        $this->assertTrue($preview['found']);
        $this->assertSame('https://scryfall.com/card/lea/161/x', $preview['uri']);
        $this->assertSame([['src' => 'https://cards.scryfall.io/normal/front/a/b/161.jpg?1', 'alt' => 'Lightning Bolt']], $preview['images']);
        $this->assertSame(['found' => false], json_decode($this->Get('/p/magic-cards/card', ['name' => 'Notacard'])->body, true));
        $this->assertSame(['Lightning Bolt', 'Lightning Helix'], json_decode($this->Get('/p/magic-cards/autocomplete', ['q' => 'light'])->body, true)['names']);
        // Its admin page searches Scryfall.
        $admin = $this->Get('/admin/plugins/magic-cards', ['q' => 'bolt']);
        $this->assertSame(200, $admin->status, $admin->body);
        $this->assertStringContainsString('[[Lightning Bolt|LEA]]', $admin->body);

        // Settings: euros, and [[...]] left alone.
        $this->Post('/admin/plugins/magic-cards/settings', ['settings' => ['currency' => 'eur', 'hover' => '1', 'printing' => 'usual']]);
        $this->Boot();
        $html = $this->Get('/article/burn')->body;
        $this->assertStringContainsString('€0.50', $html);
        $this->assertStringContainsString('Cast [[Lightning Bolt]]', $html);

        // Decklists as people paste them.
        $parse = \Xepress\Plugins\MagicCards\Decklist::Parse("Commander\n1 Krenko, Mob Boss\nDeck\n4x Sol Ring (C21) 263 *F*\nBrainstorm x3\nSB: 2 Duress\n// comment\n\n1 Pyroblast");
        $this->assertSame([
            ['qty' => 1, 'name' => 'Krenko, Mob Boss', 'set' => '', 'number' => '', 'board' => 'Commander'],
            ['qty' => 4, 'name' => 'Sol Ring', 'set' => 'c21', 'number' => '263', 'board' => 'Main'],
            ['qty' => 3, 'name' => 'Brainstorm', 'set' => '', 'number' => '', 'board' => 'Main'],
            ['qty' => 2, 'name' => 'Duress', 'set' => '', 'number' => '', 'board' => 'Sideboard'],
            ['qty' => 1, 'name' => 'Pyroblast', 'set' => '', 'number' => '', 'board' => 'Sideboard'],
        ], $parse);
        $this->Post('/admin/plugins/magic-cards/disable');
    }
}
