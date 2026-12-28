<?php
/**
 * Phoca Particles - one place where stored values are cleaned before the templates print them.
 * See docs/DEVELOPERS.md, section Security.
 *
 * Which rule a field gets follows from its name, so a new field is covered when it keeps the naming:
 *   *_link                     URL
 *   *attributes                HTML attributes
 *   *_class, *_css, *_color    class names, colours
 *   *image, *_file, *_thumbnail, *_video   paths and video ids
 *   everything else            HTML text: scripts and event handlers are removed
 */

namespace Joomla\Module\PhocaParticles\Site\Helper;

defined('_JEXEC') or die;

class PhocaParticlesSecurity
{
    private const URL_SCHEMES = ['http', 'https', 'mailto', 'tel', 'sms', 'ftp', 'geo', 'viber', 'whatsapp', 'skype'];

    public static function cleanAll(array $data, bool $allowJs = false): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = self::clean((string) $key, $value, $allowJs);
        }

        return $data;
    }

    public static function clean(string $name, $value, bool $allowJs = false)
    {
        if (\is_object($value)) {
            $copy = new \stdClass();
            foreach (get_object_vars($value) as $k => $v) {
                $copy->$k = self::clean((string) $k, $v, $allowJs);
            }

            return $copy;
        }
        if (\is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::clean((string) $k, $v, $allowJs);
            }

            return $value;
        }
        if (!\is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/attributes$/', $name)) {
            return self::attributes($value, $allowJs);
        }
        if (preg_match('/_link$/', $name)) {
            return self::url($value);
        }
        if (preg_match('/_color$/', $name)) {
            return preg_replace('/[^#a-zA-Z0-9(),.%\s\-\/]/', '', $value);
        }
        if (preg_match('/(_class|_css)$/', $name) && $name !== 'custom_css') {
            return preg_replace('/["\'<>`=]/', '', $value);
        }
        if ($name === 'custom_css') {
            // CSS goes into a <style> element: it must not be able to close it
            return str_replace('</', '<\/', $value);
        }
        if (preg_match('/(image|_file|_thumbnail|_video|_video_width|_video_height)$/', $name) && !preg_match('/_svg$/', $name)) {
            return str_replace(['"', '<', '>'], ['%22', '%3C', '%3E'], self::url($value));
        }

        return $allowJs ? $value : self::html($value);
    }

    /** Allowed in imported content. Everything else is removed. */
    private const IMPORT_TAGS = ['a', 'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'col',
        'colgroup', 'dd', 'del', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header',
        'hr', 'i', 'img', 'ins', 'li', 'mark', 'nav', 'ol', 'p', 'pre', 'q', 's', 'section', 'small', 'span', 'strong', 'sub', 'sup',
        'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul',
        'svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect', 'defs', 'lineargradient', 'radialgradient',
        'stop', 'clippath', 'mask', 'use', 'symbol', 'text', 'tspan'];

    private const IMPORT_ATTRIBUTES = ['alt', 'class', 'colspan', 'cx', 'cy', 'd', 'fill', 'fill-opacity', 'fill-rule', 'clip-path',
        'clip-rule', 'clippathunits', 'gradienttransform', 'gradientunits', 'height', 'href', 'id', 'lang', 'loading', 'mask', 'offset',
        'opacity', 'points', 'preserveaspectratio', 'r', 'rel', 'role', 'rowspan', 'rx', 'ry', 'scope', 'src', 'stop-color',
        'stop-opacity', 'stroke', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit',
        'stroke-opacity', 'stroke-width', 'style', 'tabindex', 'target', 'title', 'transform', 'viewbox', 'width', 'x', 'x1', 'x2',
        'xlink:href', 'xmlns', 'xmlns:xlink', 'y', 'y1', 'y2'];

    /** Cleaning of imported values: the same rules as clean(), but HTML and SVG go through an allow list */
    public static function cleanImport(string $name, $value)
    {
        if (\is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::cleanImport((string) $k, $v);
            }

            return $value;
        }
        if (!\is_string($value) || $value === '') {
            return $value;
        }
        $special = preg_match('/(attributes|_link|_color|_class|_css)$/', $name)
            || (preg_match('/(image|_file|_thumbnail|_video|_video_width|_video_height)$/', $name) && !preg_match('/_svg$/', $name));

        return $special ? self::clean($name, $value, false) : self::allowedHtml($value);
    }

    /** Every tag is rebuilt from the allowed parts, so the browser reads exactly what was checked */
    private static function allowedHtml(string $html): string
    {
        $html = preg_replace('/<!--.*?(-->|$)/s', '', $html);
        $html = preg_replace('/<\s*(script|style)\b[^>]*>.*?(<\s*\/\s*\1[^>]*>|$)/is', '', (string) $html);

        $pattern = '/<(\/?)([a-zA-Z][\w:\-]*)((?:[\s\/]+|[^\s"\'=<>\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?)*)>|<(?=[a-zA-Z\/!?])/';

        return (string) preg_replace_callback($pattern, function ($m) {
            if (!isset($m[2])) {
                return '&lt;';
            }
            if (!\in_array(strtolower($m[2]), self::IMPORT_TAGS, true)) {
                return '';
            }
            if ($m[1] === '/') {
                return '</' . $m[2] . '>';
            }
            preg_match_all('/([^\s"\'=<>\/]+)(\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/', $m[3], $all, PREG_SET_ORDER);
            $tag = '<' . $m[2];
            foreach ($all as $a) {
                $name = strtolower($a[1]);
                if (!\in_array($name, self::IMPORT_ATTRIBUTES, true) && !preg_match('/^(data|aria)-[\w\-]+$/', $name)) {
                    continue;
                }
                $value = html_entity_decode(($a[3] ?? '') . ($a[4] ?? '') . ($a[5] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (\in_array($name, ['href', 'src', 'xlink:href'], true) && $value !== '' && self::url($value) === '') {
                    continue;
                }
                // <use> may only point inside the same picture
                if (strtolower($m[2]) === 'use' && substr($name, -4) === 'href' && substr($value, 0, 1) !== '#') {
                    continue;
                }
                // no external addresses or CSS escapes in styles and SVG paint values
                if (!\in_array($name, ['href', 'src', 'xlink:href', 'alt', 'title'], true) && preg_match('/url\s*\(\s*(?![\'"]?#)|expression|@import|\\\\/i', $value)) {
                    continue;
                }
                $tag .= isset($a[2]) ? ' ' . $a[1] . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' : ' ' . $a[1];
            }

            return $tag . (substr(rtrim($m[3]), -1) === '/' ? ' />' : '>');
        }, (string) $html);
    }

    /** Relative URLs, anchors and the listed schemes pass; javascript:, data: and others do not. */
    public static function url(string $url): string
    {
        $probe = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $probe, $m) && !\in_array(strtolower($m[1]), self::URL_SCHEMES, true)) {
            return '';
        }

        return str_replace(['"', "'", '<', '>'], ['%22', '%27', '%3C', '%3E'], trim($url));
    }

    private static function isDangerousAttribute(string $name, string $value): bool
    {
        $name = strtolower($name);
        if (strpos($name, 'on') === 0 || $name === 'srcdoc') {
            return true;
        }
        $probe = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return (bool) preg_match('/^(javascript|vbscript|data:text)/', $probe);
    }

    /** A string such as target="_blank" rel="noopener". Returned unchanged when everything in it is allowed. */
    public static function attributes(string $value, bool $allowJs = false): string
    {
        preg_match_all('/([a-zA-Z_:][\-\w:.]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/', $value, $all, PREG_SET_ORDER);
        $keep    = [];
        $changed = false;
        foreach ($all as $a) {
            $name = strtolower($a[1]);
            $v    = ($a[2] ?? '') . ($a[3] ?? '') . ($a[4] ?? '');
            $js   = self::isDangerousAttribute($name, $v);
            // the address of a link or button has its own field
            if (\in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href'], true) || ($js && !$allowJs)) {
                $changed = true;
                continue;
            }
            $keep[] = \count($a) > 2 ? $a[1] . '="' . str_replace(['"', '<', '>'], ['&quot;', '&lt;', '&gt;'], $v) . '"' : $a[1];
        }
        $rest = preg_replace('/([a-zA-Z_:][\-\w:.]*)(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?/', '', $value);

        return (!$changed && trim($rest) === '') ? $value : implode(' ', $keep);
    }

    /**
     * Second line of defence for HTML and SVG fields (Joomla filters them when they are saved).
     * Text without anything suspicious is returned untouched.
     */
    public static function html(string $html): string
    {
        if (!preg_match('/<\s*script|on[a-z]+\s*=|javascript|vbscript|data:text|srcdoc|&(#|[a-z][a-z0-9]*;)/i', $html)) {
            return $html;
        }

        $html = preg_replace('/<!--.*?(-->|$)/s', '', $html);
        $html = preg_replace('/<\s*script\b[^>]*>.*?(<\s*\/\s*script[^>]*>|$)/is', '', $html);

        // a complete tag, or else a "<" that would start an unfinished one
        $pattern = '/<([a-zA-Z][^\s\/>]*)((?:[\s\/]+|[^\s"\'=<>\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?)*)>|<(?=[a-zA-Z!?])/';

        return (string) preg_replace_callback($pattern, function ($m) {
            if (!isset($m[1])) {
                return '&lt;';
            }
            if (preg_match('/^(script|object|embed)$/i', $m[1])) {
                return '';
            }
            $tag = preg_replace_callback(
                '/([^\s"\'=<>\/]+)(\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/',
                function ($a) {
                    $v = ($a[3] ?? '') . ($a[4] ?? '') . ($a[5] ?? '');

                    return self::isDangerousAttribute($a[1], $v) ? '' : $a[0];
                },
                $m[2]
            );

            return '<' . $m[1] . $tag . '>';
        }, $html);
    }
}
