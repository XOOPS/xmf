<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/

namespace Xmf\Presentation\Widget\Stock;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\RenderableWidgetInterface;

/** @tier extended */
#[Widget(name: 'xmf:shop', title: 'Product Cards', category: 'ecommerce', description: 'Product card grid for e-commerce modules')]
#[WidgetVariant(name: 'product-card', template: 'widget/shop/product-card.tpl')]
#[WidgetVariant(name: 'product-card-2', template: 'widget/shop/product-card-2.tpl')]
#[WidgetVariant(name: 'product-card2', template: 'widget/shop/product-card2.tpl')]
#[WidgetVariant(name: 'products-grid-4', template: 'widget/shop/products-grid-4.tpl')]
class ShopWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Section Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Product 1 Name')]
    protected string $product1Name = '';

    #[Prop(type: 'string', default: '', label: 'Product 1 Price')]
    protected string $product1Price = '';

    #[Prop(type: 'string', default: '', label: 'Product 1 Image URL')]
    protected string $product1Image = '';

    #[Prop(type: 'string', default: '', label: 'Product 2 Name')]
    protected string $product2Name = '';

    #[Prop(type: 'string', default: '', label: 'Product 2 Price')]
    protected string $product2Price = '';

    #[Prop(type: 'string', default: '', label: 'Product 2 Image URL')]
    protected string $product2Image = '';

    #[Prop(type: 'string', default: '', label: 'Product 3 Name')]
    protected string $product3Name = '';

    #[Prop(type: 'string', default: '', label: 'Product 3 Price')]
    protected string $product3Price = '';

    #[Prop(type: 'string', default: '', label: 'Product 3 Image URL')]
    protected string $product3Image = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        $products = $this->resolvedProps['products'] ?? [];
        if ($products === []) {
            $products = $this->assembleProducts();
        }

        return ['title' => $this->title, 'products' => $products];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title    = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $products = is_array($data['products'] ?? null) ? $data['products'] : [];

        $html = '<div class="xmf-shop" style="padding:4rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#fff;">';

        if ($title !== '') {
            $html .= '<h2 class="xmf-shop__title" style="font-size:2rem;font-weight:800;color:#0f172a;text-align:center;margin:0 0 2.5rem;letter-spacing:-0.025em;">' . $title . '</h2>';
        }

        $html .= '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1.5rem;max-width:960px;margin:0 auto;">';
        foreach ($products as $p) {
            $p = (array) $p;
            $name  = htmlspecialchars(self::str($p['name'] ?? ''), ENT_QUOTES);
            $price = htmlspecialchars(self::str($p['price'] ?? ''), ENT_QUOTES);
            $image = htmlspecialchars(self::str($p['image'] ?? ''), ENT_QUOTES);

            $html .= '<div class="xmf-shop__product" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.06);">';
            if ($image !== '') {
                $html .= '<div style="aspect-ratio:4/3;overflow:hidden;background:#f8fafc;">';
                $html .= '<img src="' . $image . '" alt="' . $name . '" class="xmf-shop__image" style="width:100%;height:100%;object-fit:cover;display:block;">';
                $html .= '</div>';
            } else {
                $html .= '<div style="aspect-ratio:4/3;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:2.5rem;"><i class="bi bi-image"></i></div>';
            }
            $html .= '<div style="padding:1.25rem;">';
            $html .= '<h3 class="xmf-shop__name" style="font-size:1rem;font-weight:600;color:#0f172a;margin:0 0 0.5rem;">' . $name . '</h3>';
            $html .= '<div class="xmf-shop__price" style="font-size:1.25rem;font-weight:800;color:#2563eb;">' . $price . '</div>';
            $html .= '</div></div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{name: string, price: string, image: string}> */
    private function assembleProducts(): array
    {
        $products = [];
        $specs = [
            [$this->product1Name, $this->product1Price, $this->product1Image],
            [$this->product2Name, $this->product2Price, $this->product2Image],
            [$this->product3Name, $this->product3Price, $this->product3Image],
        ];
        foreach ($specs as [$name, $price, $image]) {
            if ($name !== '') {
                $products[] = ['name' => $name, 'price' => $price, 'image' => $image];
            }
        }

        return $products;
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
