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

namespace Xmf\Presentation\Widget;

use Xmf\Container\Container;
use Xmf\Event\EventBus;
use Xmf\Presentation\Widget\Attribute\Widget as WidgetAttribute;
use Xmf\Presentation\Widget\Attribute\WidgetAsset;
use Xmf\Presentation\Widget\Attribute\WidgetCacheTag;
use Xmf\Presentation\Widget\Attribute\WidgetVariant;
use Xmf\Presentation\Widget\Attribute\WidgetLazy;
use Xmf\Presentation\Widget\Attribute\WidgetVisibility;
use Xmf\Presentation\Widget\Choice\ChoiceProviderInterface;
use Xmf\Presentation\Widget\Event\WidgetRegistered;
use Xmf\Presentation\Widget\Manifest\ManifestDiscovery;

/** @tier extended */
final class WidgetRegistry
{
    /** @var array<string, WidgetDefinition> */
    private array $definitions = [];

    public function __construct(
        private readonly Container $container,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    public function register(WidgetDefinition $definition): void
    {
        $this->definitions[$definition->name] = $definition;
        $this->eventBus?->dispatch(new WidgetRegistered($definition));
    }

    public function has(string $name): bool
    {
        return isset($this->definitions[$name]);
    }

    public function definition(string $name): ?WidgetDefinition
    {
        return $this->definitions[$name] ?? null;
    }

    public function unregister(string $name): void
    {
        unset($this->definitions[$name]);
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->definitions);
    }

    /** @return array<string, list<WidgetDefinition>> */
    public function byCategory(): array
    {
        $grouped = [];
        foreach ($this->definitions as $def) {
            $grouped[$def->category][] = $def;
        }
        return $grouped;
    }

    /** @return array<string, WidgetDefinition> */
    public function all(): array
    {
        return $this->definitions;
    }

    /**
     * Create a widget instance by name.
     *
     * @param array<string, mixed> $props
     *
     * @throws \RuntimeException if widget name not registered
     */
    public function create(string $name, array $props = []): WidgetInterface
    {
        $def = $this->definitions[$name] ?? null;
        if ($def === null) {
            throw new \RuntimeException("Widget '{$name}' is not registered.");
        }

        if ($def->isClassBased() && $def->class !== null) {
            return $this->createClassBased($def, $props);
        }

        return $this->createManifestBased($def, $props);
    }

    /**
     * Discover #[Widget]-attributed classes in a directory.
     * Scans PHP files, uses reflection to find the attribute.
     */
    public function discoverClasses(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            try {
                // SAFETY: Pre-screen the file source for the #[Widget] attribute
                // string BEFORE loading it. This avoids require_once on files that
                // would cause uncatchable compile-time fatals (method signature
                // incompatibilities, missing parent classes, etc.).
                // Only files containing 'Widget(' or 'Widget\Widget' are candidates.
                if (!$this->fileContainsWidgetAttribute($file->getPathname())) {
                    continue;
                }

                $className = $this->resolveClassName($file->getPathname());
                if ($className === null) {
                    continue;
                }

                // Only load the file if the class isn't already known
                if (!class_exists($className, false)) {
                    require_once $file->getPathname();
                }

                if (!class_exists($className, false)) {
                    continue;
                }

                $ref = new \ReflectionClass($className);
                $widgetAttrs = $ref->getAttributes(WidgetAttribute::class);
                if ($widgetAttrs === []) {
                    continue;
                }

                $def = $this->buildDefinitionFromClass($ref, $widgetAttrs[0]->newInstance());
                $this->register($def);
            } catch (\Throwable) {
                // Skip files that can't be loaded — runtime errors only
                continue;
            }
        }
    }

    /**
     * Discover widget.json manifests in a directory.
     */
    public function discoverManifests(string $directory): void
    {
        $discovery = new ManifestDiscovery();
        $definitions = $discovery->discover($directory);
        foreach ($definitions as $def) {
            $this->register($def);
        }
    }

    /**
     * The class that reads the choices of a field, or null when the field has none.
     * It comes from the container when it is registered there. Otherwise it is created without arguments.
     *
     * @param string $widget name of the widget
     * @param string $prop   name of the field
     * @return ChoiceProviderInterface|null null also when the class does not exist any more
     */
    public function choiceProvider(string $widget, string $prop): ?ChoiceProviderInterface
    {
        $class = ($this->definition($widget)?->propSchema()->definitions()[$prop] ?? null)?->choices;
        if ($class === null || !class_exists($class)) {
            return null;
        }
        $provider = $this->container->has($class) ? $this->container->get($class) : new $class();

        return $provider instanceof ChoiceProviderInterface ? $provider : null;
    }

    // --- Private helpers ---

    /**
     * @param array<string, mixed> $props
     */
    private function createClassBased(WidgetDefinition $def, array $props): WidgetInterface
    {
        /** @var class-string $class */
        $class = $def->class;
        $ref = new \ReflectionClass($class);
        $constructor = $ref->getConstructor();

        // Build constructor args: first 2 are always WidgetDefinition + props
        // Additional params are resolved from Container
        /** @var list<mixed> $args */
        $args = [$def, $props];

        if ($constructor !== null) {
            $params = $constructor->getParameters();
            $paramCount = count($params);
            // Skip the first two (definition, props) — resolve the rest
            for ($i = 2; $i < $paramCount; $i++) {
                $param = $params[$i];
                $type = $param->getType();
                if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                    $typeName = $type->getName();
                    if ($this->container->has($typeName)) {
                        $args[] = $this->container->get($typeName);
                    } elseif ($param->isDefaultValueAvailable()) {
                        $args[] = $param->getDefaultValue();
                    } else {
                        $args[] = null;
                    }
                } elseif ($param->isDefaultValueAvailable()) {
                    $args[] = $param->getDefaultValue();
                }
            }
        }

        $widget = $ref->newInstanceArgs($args);
        assert($widget instanceof WidgetInterface);
        return $widget;
    }

    /**
     * @param array<string, mixed> $props
     */
    private function createManifestBased(WidgetDefinition $def, array $props): WidgetInterface
    {
        $resolvedProps = $def->propSchema()->resolve($props);

        $dataProvider = null;
        if ($def->dataProviderClass !== null && class_exists($def->dataProviderClass)) {
            // Resolve via container if registered (for providers with dependencies)
            // Fall back to direct instantiation for simple providers
            if ($this->container->has($def->dataProviderClass)) {
                $provider = $this->container->get($def->dataProviderClass);
            } else {
                /** @var class-string $providerClass */
                $providerClass = $def->dataProviderClass;
                $provider = new $providerClass();
            }
            if ($provider instanceof DataProviderInterface) {
                $dataProvider = $provider;
            }
        }

        return new ManifestWidget($def, $resolvedProps, $dataProvider);
    }

    /**
     * Build a WidgetDefinition from a reflected class with #[Widget] attribute.
     *
     * @param \ReflectionClass<object> $ref
     */
    private function buildDefinitionFromClass(\ReflectionClass $ref, WidgetAttribute $attr): WidgetDefinition
    {
        /** @var class-string<WidgetInterface> $className */
        $className = $ref->getName();
        $schema = PropSchema::fromClass($className);

        // Read #[WidgetVariant] attributes
        $variants = [];
        foreach ($ref->getAttributes(WidgetVariant::class) as $va) {
            $v = $va->newInstance();
            $variants[] = new WidgetVariantDef($v->name, $v->template, $v->defaultProps);
        }

        // Read #[WidgetAsset] attributes
        $assets = [];
        foreach ($ref->getAttributes(WidgetAsset::class) as $aa) {
            $a = $aa->newInstance();
            $assets[] = new WidgetAssetDef($a->css, $a->js, $a->position, $a->variant);
        }

        // Read #[WidgetCacheTag] attributes
        $cacheTags = [];
        foreach ($ref->getAttributes(WidgetCacheTag::class) as $ta) {
            $cacheTags[] = $ta->newInstance()->tag;
        }

        // Read #[WidgetVisibility] attribute
        $visibilityGroups = [];
        $visAttrs = $ref->getAttributes(WidgetVisibility::class);
        if ($visAttrs !== []) {
            $visibilityGroups = $visAttrs[0]->newInstance()->groups;
        }

        // Read #[WidgetLazy] attribute
        $isLazy = false;
        $lazyPlaceholder = '<div class="widget-loading"></div>';
        $lazyNoscriptFallback = true;
        $lazyAttrs = $ref->getAttributes(WidgetLazy::class);
        if ($lazyAttrs !== []) {
            $lazy = $lazyAttrs[0]->newInstance();
            $isLazy = true;
            $lazyPlaceholder = $lazy->placeholder;
            $lazyNoscriptFallback = $lazy->noscriptFallback;
        }

        return new WidgetDefinition(
            name: $attr->name,
            title: $attr->title,
            category: $attr->category,
            cacheTtl: $attr->cacheTtl,
            template: $attr->template,
            description: $attr->description,
            class: $className,
            manifestPath: null,
            dataProviderClass: null,
            schema: $schema,
            variants: $variants,
            assets: $assets,
            cacheTags: $cacheTags,
            visibilityGroups: $visibilityGroups,
            isLazy: $isLazy,
            lazyPlaceholder: $lazyPlaceholder,
            lazyNoscriptFallback: $lazyNoscriptFallback,
            apiEnabled: $attr->api,
        );
    }

    /**
     * Attempt to resolve a PHP file to a fully-qualified class name.
     * Uses token parsing to find the namespace + class.
     */
    /**
     * Quick pre-screen: does this file's source contain the #[Widget] attribute?
     *
     * This is a string-level check — no parsing, no autoloading, no require.
     * It prevents loading files that would cause uncatchable compile-time fatals
     * (method signature mismatches, missing base classes, etc.).
     *
     * The check looks for either the full namespace import or the short form:
     *   - use Xmf\Presentation\Widget\Attribute\Widget;  (then #[Widget(...)])
     *   - #[\Xmf\Presentation\Widget\Attribute\Widget(...)]  (fully qualified)
     */
    private function fileContainsWidgetAttribute(string $filePath): bool
    {
        $source = file_get_contents($filePath);
        if ($source === false) {
            return false;
        }

        // Quick bail: if the string 'Widget' doesn't appear at all, skip
        if (strpos($source, 'Widget') === false) {
            return false;
        }

        // Check for the import + attribute usage pattern
        if (strpos($source, 'Xmf\\Presentation\\Widget\\Attribute\\Widget') !== false) {
            return true;
        }

        // Check for short attribute form after use-import
        // (file has "use ...Widget\Attribute\Widget" or "use ...Widget\Attribute\Widget as")
        if (preg_match('/use\s+\S*Widget\\\\Attribute\\\\Widget[\s;]/', $source) === 1) {
            return true;
        }

        return false;
    }

    private function resolveClassName(string $filePath): ?string
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return null;
        }

        $namespace = '';
        $class = '';

        // Simple token-based extraction
        $tokens = token_get_all($content);
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if (!is_array($tokens[$i])) {
                continue;
            }

            if ($tokens[$i][0] === T_NAMESPACE) {
                $namespace = '';
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_NAME_QUALIFIED, T_STRING], true)) {
                        $namespace .= $tokens[$j][1];
                    } elseif (is_string($tokens[$j]) && $tokens[$j] === ';') {
                        break;
                    }
                }
            }

            if ($tokens[$i][0] === T_CLASS) {
                // Make sure it's not `::class`
                if ($i > 0 && is_array($tokens[$i - 1]) && $tokens[$i - 1][0] === T_DOUBLE_COLON) {
                    continue;
                }
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $class = $tokens[$j][1];
                        break 2;
                    }
                }
            }
        }

        if ($class === '') {
            return null;
        }

        return $namespace !== '' ? $namespace . '\\' . $class : $class;
    }
}
