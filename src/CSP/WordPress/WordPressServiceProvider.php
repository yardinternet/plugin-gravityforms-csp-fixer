<?php

namespace Yard\CSP\WordPress;

use Yard\CSP\Foundation\ServiceProvider;

class WordPressServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->plugin->loader->addAction('wp_enqueue_scripts', $this, 'enqueueReplacementScripts', 10, 0);
        $this->plugin->loader->addFilter('render_block', $this, 'moveInlineStyles', 10, 2);
    }

    public function enqueueReplacementScripts(): void
    {
        $wpScripts = wp_scripts();

        // https://github.com/WordPress/WordPress/blob/master/wp-includes/js/dist/a11y.js unsafe inline style attribute
        if (isset($wpScripts->registered['wp-a11y'])) {
            $wpScripts->registered['wp-a11y']->src = sprintf('%s/public/replacements/js/a11y.js', $this->plugin->getPluginUrl());
        }
        wp_enqueue_style('wp-a11y-css', sprintf('%s/public/replacements/css/a11y.css', $this->plugin->getPluginUrl()), [], false);

        // Mirrors core block selectors that depend on the `style` attribute, which moveInlineStyles() removes.
        wp_enqueue_style('yard-csp-fixer-blocks', sprintf('%s/public/css/blocks.css', $this->plugin->getPluginUrl()), [], $this->plugin->getVersion());

        // https://github.com/WordPress/WordPress/blob/master/wp-includes/js/plupload/moxie.js unsafe inline style attribute
        if (isset($wpScripts->registered['moxiejs'])) {
            $wpScripts->registered['moxiejs']->src = sprintf('%s/public/replacements/js/moxie.js', $this->plugin->getPluginUrl());
        }
    }

    public function moveInlineStyles(string $blockContent, array $block): string
    {
        $htmlProcessor = \WP_HTML_Processor::create_fragment($blockContent);
        $cssRules = [];
        $excludeFromCssRules = [
            'yard-blocks/iconlist-item',
        ];
        $shouldExcludeFromCss = in_array($block['blockName'], $excludeFromCssRules, true);

        while ($htmlProcessor->next_tag()) {
            $styleAttribute = $htmlProcessor->get_attribute('style');
            if (! $styleAttribute) {
                continue;
            }

            $rules = array_filter(explode(';', $styleAttribute));
            $declarations = [];
            foreach ($rules as $rule) {
                $ruleElements = explode(':', $rule, 2);
                if (empty($ruleElements[1])) {
                    continue;
                }
                $declarations[trim($ruleElements[0])] = trim($ruleElements[1]);
            }

            if (! empty($declarations) && ! $shouldExcludeFromCss) {
                $cspClass = wp_unique_prefixed_id('yard-csp-fixer-block-');
                $classes = iterator_to_array($htmlProcessor->class_list());
                $classes[] = $cspClass;

                // Class and tag names come decoded from the HTML and end up in an inline <style> element,
                // so every part of the selector is escaped as a CSS identifier (e.g. `</style>` can't escape).
                $selector = sprintf(
                    '%s.%s',
                    implode(' ', array_map(fn (string $tag): string => $this->escapeCssIdentifier(strtolower($tag)), $htmlProcessor->get_breadcrumbs())),
                    implode('.', array_map([$this, 'escapeCssIdentifier'], $classes)),
                );
                $cssRules[] = [
                    'selector' => $selector,
                    'declarations' => $declarations,
                ];

                $htmlProcessor->add_class($cspClass);
                $htmlProcessor->set_attribute('data-inline-style', $styleAttribute);
            }
            $htmlProcessor->remove_attribute('style');
        }

        if (! empty($cssRules) && ! $shouldExcludeFromCss) {
            wp_register_style('yard-csp-fixer', false);
            wp_enqueue_style('yard-csp-fixer');
            wp_add_inline_style(
                'yard-csp-fixer',
                wp_style_engine_get_stylesheet_from_css_rules($cssRules)
            );
        }

        return $htmlProcessor->get_updated_html();
    }

    /**
     * Escapes a string for use as a CSS identifier, following CSS.escape() in the browser.
     * Every ASCII character outside [a-zA-Z0-9_-] is written as a hex escape, so the result can
     * never contain characters such as `<`, `>`, `{`, `}`, `;` or quotes. Non-ASCII is kept as is.
	 *
	 * @since 0.1.5
     */
    private function escapeCssIdentifier(string $identifier): string
    {
        $chars = preg_split('//u', $identifier, -1, PREG_SPLIT_NO_EMPTY);

        // Invalid UTF-8: escape byte by byte so nothing can slip through unescaped.
        if (false === $chars) {
            $chars = str_split($identifier);
        }

        $escaped = '';
        $length = count($chars);

        foreach ($chars as $i => $char) {
            $codePoint = 1 === strlen($char) ? ord($char) : null;

            if (null === $codePoint) {
                $escaped .= $char; // Multi-byte UTF-8 (U+0080 and up) is a valid identifier character.
                continue;
            }

            $isDigit = $codePoint >= 0x30 && $codePoint <= 0x39;

            $mustEscape = 1 !== preg_match('/^[a-zA-Z0-9_-]$/', $char)
                || (0 === $i && $isDigit)
                || (1 === $i && $isDigit && '-' === $chars[0])
                || (0 === $i && '-' === $char && 1 === $length);

            if (0 === $codePoint) {
                $escaped .= "\u{FFFD}";
            } elseif ($mustEscape) {
                $escaped .= sprintf('\\%x ', $codePoint);
            } else {
                $escaped .= $char;
            }
        }

        return $escaped;
    }
}
