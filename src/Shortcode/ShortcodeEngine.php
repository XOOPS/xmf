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

namespace Xmf\Shortcode;

use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Parser\RegularParser;
use Thunder\Shortcode\Processor\Processor;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * Unified shortcode processing engine for XMF.
 *
 * Wraps thunderer/shortcode with an XMF-friendly API.
 * Modules register handlers for their shortcode tags.
 * The engine processes text content, replacing shortcodes with handler output.
 *
 * Usage:
 *   $engine = new ShortcodeEngine();
 *   $engine->addHandler('xmf', function (ShortcodeInterface $s): string {
 *       return '<div>' . $s->getParameter('title') . '</div>';
 *   });
 *   $result = $engine->process('Hello [xmf title="World"/] there');
 *
 * Supports:
 *   - Self-closing:  [tag attr="value" /]
 *   - Enclosing:     [tag]content[/tag]
 *   - Nested:        [outer][inner/][/outer]
 *   - WordPress-style attributes
 *
 * @tier core
 */
final class ShortcodeEngine
{
    private HandlerContainer $handlers;

    /** @var array<string, true> */
    private array $registeredTags = [];

    private ?Processor $processor = null;

    public function __construct()
    {
        $this->handlers = new HandlerContainer();
    }

    /**
     * Register a handler for a shortcode tag.
     *
     * The handler receives a ShortcodeInterface object with:
     *   - getName(): string -- the tag name
     *   - getParameter(name, default): ?string -- get a parameter
     *   - getParameters(): array -- all parameters
     *   - getContent(): ?string -- enclosing content (null for self-closing)
     *
     * @param callable(ShortcodeInterface): string $handler
     *
     * @throws \RuntimeException if the tag name is already registered
     */
    public function addHandler(string $tag, callable $handler): self
    {
        $this->handlers->add($tag, $handler);
        $this->registeredTags[$tag] = true;
        $this->processor = null; // invalidate cached processor

        return $this;
    }

    /**
     * Check if a handler is registered for a tag.
     */
    public function hasHandler(string $tag): bool
    {
        return isset($this->registeredTags[$tag]);
    }

    /**
     * Process text content, replacing all registered shortcodes with handler output.
     *
     * Content inside <pre> blocks is automatically protected from processing,
     * so code examples showing raw shortcode syntax render as text.
     *
     * Unregistered shortcodes are left as-is in the content by default.
     * Use setDefaultHandler() to change unregistered shortcode behavior.
     */
    public function process(string $content): string
    {
        if ($this->processor === null) {
            $this->processor = new Processor(new RegularParser(), $this->handlers);
        }

        // Protect <pre>...</pre> blocks from shortcode processing
        $preBlocks = [];
        $protected = preg_replace_callback(
            '/<pre[^>]*>.*?<\/pre>/si',
            static function (array $match) use (&$preBlocks): string {
                $key = '<!--XMF_PRE_' . count($preBlocks) . '-->';
                $preBlocks[$key] = $match[0];
                return $key;
            },
            $content,
        );

        $result = $this->processor->process($protected ?? $content);

        // Restore protected <pre> blocks
        if ($preBlocks !== []) {
            $result = str_replace(array_keys($preBlocks), array_values($preBlocks), $result);
        }

        return $result;
    }

    /**
     * Set the default handler for unregistered shortcodes.
     *
     * @param callable(ShortcodeInterface): string $handler
     */
    public function setDefaultHandler(callable $handler): self
    {
        $this->handlers->setDefault($handler);
        $this->processor = null;

        return $this;
    }
}
