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

/**
 * Renders contact/newsletter form HTML only. Does NOT process submissions.
 * The actionUrl prop must point to a module-specific handler. Template includes securityToken.
 *
 * @tier extended
 */
#[Widget(name: 'xmf:contact', title: 'Contact Form', category: 'forms', description: 'Contact and newsletter form sections')]
#[WidgetVariant(name: 'simple', template: 'widget/contact/simple.tpl')]
#[WidgetVariant(name: 'simple-2', template: 'widget/contact/simple-2.tpl')]
#[WidgetVariant(name: 'split', template: 'widget/contact/split.tpl')]
#[WidgetVariant(name: 'form', template: 'widget/contact/form.tpl')]
#[WidgetVariant(name: 'form-with-details', template: 'widget/contact/form-with-details.tpl')]
#[WidgetVariant(name: 'float', template: 'widget/contact/float.tpl')]
#[WidgetVariant(name: 'newsletter', template: 'widget/contact/newsletter.tpl')]
#[WidgetVariant(name: 'subscription', template: 'widget/contact/subscription.tpl')]
#[WidgetVariant(name: 'form-contact', template: 'widget/contact/form-contact.tpl')]
class ContactWidget extends AbstractWidget implements RenderableWidgetInterface
{
    #[Prop(type: 'string', default: '', label: 'Title')]
    protected string $title = '';

    #[Prop(type: 'string', default: '', label: 'Subtitle')]
    protected string $subtitle = '';

    #[Prop(type: 'string', default: 'Send', label: 'Submit Button Text')]
    protected string $submitText = 'Send';

    #[Prop(type: 'string', default: '', label: 'Form Action URL')]
    protected string $actionUrl = '';

    #[Prop(type: 'string', default: '', label: 'Contact Email')]
    protected string $email = '';

    #[Prop(type: 'string', default: '', label: 'Phone Number')]
    protected string $phone = '';

    #[Prop(type: 'string', default: '', label: 'Address')]
    protected string $address = '';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return [
            'title' => $this->title, 'subtitle' => $this->subtitle,
            'submitText' => $this->submitText, 'actionUrl' => $this->actionUrl,
            'email' => $this->email, 'phone' => $this->phone, 'address' => $this->address,
            'fields' => $this->resolvedProps['fields'] ?? [],
        ];
    }

    /** @param array<string, mixed> $data */
    public function renderHtml(array $data): string
    {
        $title    = htmlspecialchars(self::str($data['title'] ?? ''), ENT_QUOTES);
        $subtitle = htmlspecialchars(self::str($data['subtitle'] ?? ''), ENT_QUOTES);
        $action   = htmlspecialchars(self::str($data['actionUrl'] ?? ''), ENT_QUOTES);
        $submit   = htmlspecialchars(self::str($data['submitText'] ?? 'Send'), ENT_QUOTES);
        $email    = htmlspecialchars(self::str($data['email'] ?? ''), ENT_QUOTES);
        $phone    = htmlspecialchars(self::str($data['phone'] ?? ''), ENT_QUOTES);
        $address  = htmlspecialchars(self::str($data['address'] ?? ''), ENT_QUOTES);

        $inputStyle  = 'display:block;width:100%;padding:0.75rem 1rem;font-size:0.925rem;font-family:inherit;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;color:#0f172a;box-sizing:border-box;';
        $labelStyle  = 'display:block;font-size:0.8rem;font-weight:600;color:#334155;margin-bottom:0.375rem;';

        $html = '<div class="xmf-contact" style="padding:4rem 2rem;font-family:system-ui,-apple-system,sans-serif;background:#fff;">';
        $html .= '<div style="max-width:560px;margin:0 auto;">';

        // Header
        if ($title !== '') {
            $html .= '<h2 class="xmf-contact__title" style="font-size:2rem;font-weight:800;color:#0f172a;margin:0 0 0.5rem;text-align:center;letter-spacing:-0.025em;">' . $title . '</h2>';
        }
        if ($subtitle !== '') {
            $html .= '<p style="font-size:1.05rem;color:#64748b;margin:0 0 2rem;text-align:center;line-height:1.6;">' . $subtitle . '</p>';
        }

        // Contact details
        $hasDetails = ($email !== '' || $phone !== '' || $address !== '');
        if ($hasDetails) {
            $html .= '<div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-bottom:2rem;justify-content:center;">';
            if ($email !== '') {
                $html .= '<div style="display:flex;align-items:center;gap:0.5rem;font-size:0.9rem;color:#334155;"><i class="bi bi-envelope" style="color:#2563eb;"></i> ' . $email . '</div>';
            }
            if ($phone !== '') {
                $html .= '<div style="display:flex;align-items:center;gap:0.5rem;font-size:0.9rem;color:#334155;"><i class="bi bi-telephone" style="color:#2563eb;"></i> ' . $phone . '</div>';
            }
            if ($address !== '') {
                $html .= '<div style="display:flex;align-items:center;gap:0.5rem;font-size:0.9rem;color:#334155;"><i class="bi bi-geo-alt" style="color:#2563eb;"></i> ' . $address . '</div>';
            }
            $html .= '</div>';
        }

        // Form
        $html .= '<form class="xmf-contact__form" action="' . $action . '" method="post" style="display:flex;flex-direction:column;gap:1.25rem;">';
        $html .= '<div><label style="' . $labelStyle . '">Name</label><input type="text" name="name" style="' . $inputStyle . '" placeholder="Your name"></div>';
        $html .= '<div><label style="' . $labelStyle . '">Email</label><input type="email" name="email" style="' . $inputStyle . '" placeholder="you@example.com"></div>';
        $html .= '<div><label style="' . $labelStyle . '">Message</label><textarea name="message" rows="4" style="' . $inputStyle . 'resize:vertical;" placeholder="How can we help?"></textarea></div>';
        $html .= '<button type="submit" class="xmf-contact__submit" style="padding:0.875rem 2rem;background:#2563eb;color:#fff;font-size:1rem;font-weight:600;border:none;border-radius:8px;cursor:pointer;font-family:inherit;">' . $submit . '</button>';
        $html .= '</form></div></div>';

        return $html;
    }

    private static function str(mixed $value): string { return is_scalar($value) || $value instanceof \Stringable ? (string) $value : ''; }
}
