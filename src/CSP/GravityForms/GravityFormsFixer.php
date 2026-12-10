<?php

namespace Yard\CSP\GravityForms;

use WP_HTML_Tag_Processor;

class GravityFormsFixer
{
    /**
     * Moves inline event handler attributes (onclick, onchange, ...) into nonce'd inline scripts.
     *
     * Only real attributes of real tags are handled, parsed with the HTML API. Text that merely
     * looks like an attribute (e.g. a kses-safe label containing `onclick="..."`) is left alone,
     * so it can never be turned into executable script.
     */
    private function handleInlineEvents(string $formString): string
    {
        $processor = new WP_HTML_Tag_Processor($formString);
        $scriptTags = [];
        $scriptIds = [];

        while ($processor->next_tag()) {
            $attributeNames = $processor->get_attribute_names_with_prefix('on');

            if (empty($attributeNames)) {
                continue;
            }

            foreach ($attributeNames as $attributeName) {
                $event = substr($attributeName, 2);
                $handlerCode = $processor->get_attribute($attributeName);

                // Only plain event names are used in the generated selector and script.
                if (1 !== preg_match('/^[a-z]+$/', $event) || ! is_string($handlerCode) || '' === trim($handlerCode)) {
                    continue;
                }

                // Never allow the handler to break out of the generated script element.
                // The attribute is left in place, so a strict CSP blocks it instead of a nonce making it executable.
                if (1 === preg_match('/<\/script|<!--/i', $handlerCode)) {
                    continue;
                }

                $scriptId = 'eventListener_' . $event . '_' . substr(md5($handlerCode), 0, 10);

                $processor->remove_attribute($attributeName);
                $processor->set_attribute(sprintf('data-on%s-handler', $event), $scriptId);

                // Don't add duplicate scripts (elements with same handler code)
                if (in_array($scriptId, $scriptIds, true)) {
                    continue;
                }

                /**
                 * Add event listener to document which handles event delegation
                 * in case of multiple elements sharing same event listener
                 * (e.g. gravity forms list field add/remove button)
                 * .call() is used to delegate proper "this" keyword to original event handler
                 */
                $scriptIds[] = $scriptId;
                $scriptTags[] = wp_get_inline_script_tag(
                    sprintf(
                        'document.addEventListener("%2$s", function(e) {
                            const parent = e.target.closest("[data-on%2$s-handler=%1$s]");

                            if (parent) {
                                (function(element){ %3$s })(parent);
                            }
                        });',
                        $scriptId,
                        $event,
                        str_replace('this', 'element', $handlerCode)
                    ),
                    [
                        'id' => $scriptId,
                    ]
                );
            }
        }

        $formString = $processor->get_updated_html();

        if ([] !== $scriptTags) {
            $formClosePosition = strpos($formString, '</form>');

            // Add scripts before closing form tag. Appending to the end of the form HTML doesn't work with AJAX.
            if (false !== $formClosePosition) {
                return substr($formString, 0, $formClosePosition) . implode('', $scriptTags) . substr($formString, $formClosePosition);
            }
        }

        return $formString;
    }

    /**
     * Moves style attributes into a data-style attribute that is applied with JavaScript.
     * Only real attributes are handled and the new attribute value is escaped by the HTML API.
     */
    private function handleStyleAttribute(string $formString): string
    {
        $processor = new WP_HTML_Tag_Processor($formString);

        while ($processor->next_tag()) {
            $styleAttribute = $processor->get_attribute('style');

            if (null === $styleAttribute) {
                continue;
            }

            $processor->remove_attribute('style');

            if (! is_string($styleAttribute)) {
                continue;
            }

            $styleArray = [];
            foreach (array_filter(explode(';', trim($styleAttribute))) as $rule) {
                $ruleElements = explode(':', $rule, 2);
                if (! isset($ruleElements[1]) || '' === trim($ruleElements[0])) {
                    continue;
                }
                $styleArray[trim($ruleElements[0])] = trim($ruleElements[1]);
            }

            if ([] !== $styleArray) {
                $processor->set_attribute('data-style', (string) \wp_json_encode($styleArray));
            }
        }

        return $processor->get_updated_html();
    }

    private function handleInlineJavaScriptVoid(string $formString): string
    {
        $pattern = '/href\s*=\s*([\'"])javascript:void\(0\);\1/m';

        return preg_replace_callback(
            $pattern,
            function (): string {
                return ' href="#"';
            },
            $formString
        );
    }

    public function modifyFormHtml(string $formString, array $form): string
    {
        $formString = $this->handleInlineEvents($formString);
        $formString = $this->handleStyleAttribute($formString);
        $formString = $this->handleInlineJavaScriptVoid($formString);

        return $formString;
    }
}
