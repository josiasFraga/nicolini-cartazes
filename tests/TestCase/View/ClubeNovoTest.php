<?php

declare(strict_types=1);

namespace App\Test\TestCase\View;

use Cake\Core\Configure;
use Cake\ORM\Entity;
use Cake\Routing\Router;
use Cake\View\View;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

class ClubeNovoTest extends TestCase
{
    public function testThemeReplacesOnlyNicoliniHeader(): void
    {
        foreach (['A3', 'A4', 'A5', 'A6'] as $size) {
            $html = $this->renderPoster($size, 'nicolini', 'black_friday_2023');
            $this->assertStringContainsString("black_friday_2023/$size/nicolini.png", $html);
            $this->assertStringContainsString('clube-nicolini-tema', $html);
            $this->assertStringNotContainsString('clube/tag.webp', $html);
            $this->assertStringNotContainsString('OFERTA', $html);
            $this->assertStringContainsString('clube/qr_code.png', $html);
            $this->assertStringContainsString('PRECO NO CLUBE', $html);
            $this->assertStringContainsString('Produto teste', $html);
            $this->assertStringContainsString('Limite 5', $html);
            $this->assertStringContainsString("class='definitive-price'>10", $html);
            $this->assertStringContainsString("class='definitive-price'>8", $html);
        }
    }

    public function testNicoliniWithoutThemeKeepsOriginalHeader(): void
    {
        foreach (['A3', 'A4', 'A5', 'A6'] as $size) {
            $html = $this->renderPoster($size, 'nicolini', '');
            $this->assertStringContainsString('clube/tag.webp', $html);
            $this->assertStringContainsString('OFERTA', $html);
            $this->assertStringContainsString('clube/qr_code.png', $html);
            $this->assertStringNotContainsString('clube-nicolini-tema', $html);
            $this->assertStringNotContainsString('clube-nicolini-com-tema', $html);
        }
    }

    public function testOtherStoresKeepTheirHeaderBehavior(): void
    {
        foreach (['A3', 'A4', 'A5', 'A6'] as $size) {
            foreach (['atacadao', 'engenho'] as $store) {
                foreach (['', 'black_friday_2023'] as $theme) {
                    $html = $this->renderPoster($size, $store, $theme);
                    $image = $theme !== ''
                        ? "$theme/$size/$store.png"
                        : 'clube/' . $store . (in_array($size, ['A3', 'A4']) ? '_vertical' : '') . '.png';
                    $this->assertStringContainsString($image, $html);
                    $this->assertStringNotContainsString('clube-nicolini-tema', $html);
                }
            }
        }
    }

    public function testA1RemainsWithoutThemeHeader(): void
    {
        foreach (['A1', 'A1H'] as $size) {
            $html = $this->renderPoster($size, 'nicolini', 'black_friday_2023');
            $this->assertStringNotContainsString('black_friday_2023', $html);
            $this->assertStringNotContainsString('item_header', $html);
        }
    }

    public function testA5GroupsTwoCompleteClubOffersPerSheet(): void
    {
        $view = $this->createView('A5', 'nicolini', 'black_friday_2023');
        $view->set([
            'gruposTamanhoCartaz' => array_fill(0, 6, new Entity([
                'tipo_cartaz_slug' => 'clube-novo',
                'VlrVenda' => 11.98,
                'precoclube' => 10.99,
                'descricao_impressao' => 'VINHO TRADICAO BRANCO SECO 1,450L',
                'limite' => 8,
                'un_medida' => 'UN',
                'unidade' => 'UN',
            ])),
            'dimensoes_cartaz' => ['w' => 210, 'h' => 297, 'label' => 'A5'],
            'dados_loja' => [
                'class' => 'nicolini',
                'logo' => 'nicolini.png',
                'nome' => 'Nicolini',
                'logo_style' => 'height: 60%; width: 100%;',
            ],
        ]);
        $html = $view->render('Promocoes/cartazes', false);
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $pages = $xpath->query('//div[@class="page A5 clube-novo"]');

        $this->assertCount(3, $pages);
        foreach ($pages as $page) {
            $this->assertCount(2, $xpath->query('./div[@class="row"]', $page));
            $this->assertCount(2, $xpath->query('.//div[@class="item_header clube-nicolini-tema"]', $page));
            $this->assertCount(2, $xpath->query('.//div[@class="club_qrcode bs_text_center"]/img', $page));
            $this->assertCount(2, $xpath->query('.//h1[text()="PRECO NO CLUBE"]', $page));
        }
    }

    private function renderPoster(string $size, string $store, string $theme): string
    {
        $view = $this->createView($size, $store, $theme);
        $folder = in_array($size, ['A5', 'A6']) ? '' : $size . '/';
        return $view->element('folders/' . $folder . 'clube-novo');
    }

    private function createView(string $size, string $store, string $theme): View
    {
        $templates = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR;
        Configure::write('App.paths.templates', [$templates]);
        Configure::write('App.encoding', 'UTF-8');
        Router::fullBaseUrl('http://localhost');
        $view = new View();
        $view->set([
            'promocao' => new Entity([
                'VlrVenda' => 10.50,
                'precoclube' => 8.25,
                'descricao_impressao' => 'Produto teste',
                'limite' => 5,
                'un_medida' => 'UN',
                'unidade' => 'UN',
                'CODIGOINT' => 123,
            ]),
            'dados_loja' => [
                'class' => $store,
                'logo' => $store . '.png',
                'nome' => ucfirst($store),
            ],
            'tamanhoCartaz' => $size,
            'tema' => $theme,
        ]);
        return $view;
    }
}
