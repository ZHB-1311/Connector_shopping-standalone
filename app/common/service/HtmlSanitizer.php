<?php
// +----------------------------------------------------------------------
// | 富文本白名单清洗（公告正文）
// | 只保留排版标签与安全属性，阻断脚本、事件属性、危险协议
// +----------------------------------------------------------------------

namespace app\common\service;

class HtmlSanitizer
{
    /** 允许保留的标签 */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'ul', 'ol', 'li', 'blockquote',
        'a', 'span', 'div', 'img',
    ];

    /** 整段删除（含内容）的危险标签 */
    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'textarea', 'select', 'option',
        'link', 'meta', 'base', 'noscript', 'template', 'frame', 'frameset', 'applet',
    ];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML(
            '<?xml encoding="utf-8" ?><div data-sanitize-root="1">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            return self::fallback($html);
        }

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('data-sanitize-root') === '1') {
                $root = $div;
                break;
            }
        }
        if (!$root) {
            return self::fallback($html);
        }

        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            /** @var \DOMElement $child */
            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                if ($child->parentNode) {
                    $child->parentNode->removeChild($child);
                }
                continue;
            }

            self::walk($child);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                self::unwrap($child);
                continue;
            }

            self::filterAttributes($child, $tag);
            // 链接地址不安全时把 <a> 拆成普通文本，避免留下无目标的链接样式
            if ($tag === 'a' && !$child->hasAttribute('href')) {
                self::unwrap($child);
            }
        }
    }

    private static function filterAttributes(\DOMElement $el, string $tag): void
    {
        $keep = [];
        if ($tag === 'a') {
            $keep = ['href', 'title', 'target', 'rel'];
        } elseif ($tag === 'img') {
            $keep = ['src', 'alt', 'title', 'width', 'height'];
        } elseif (in_array($tag, ['p', 'span', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $keep = ['style'];
        }

        $remove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, $keep, true) || strpos($name, 'on') === 0) {
                $remove[] = $name;
            }
        }
        foreach ($remove as $name) {
            $el->removeAttribute($name);
        }

        if ($tag === 'img') {
            $src = trim($el->getAttribute('src'));
            if ($src === '' || !self::isSafeUrl($src)) {
                if ($el->parentNode) {
                    $el->parentNode->removeChild($el);
                }
                return;
            }
            foreach (['width', 'height'] as $dim) {
                if ($el->hasAttribute($dim) && !preg_match('/^\d{1,4}$/', trim($el->getAttribute($dim)))) {
                    $el->removeAttribute($dim);
                }
            }
            // 长页面里的图片延迟加载
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
            return;
        }

        if ($tag === 'a') {
            $href = trim($el->getAttribute('href'));
            if ($href === '' || !self::isSafeUrl($href)) {
                $el->removeAttribute('href');
            }
            $target = strtolower(trim($el->getAttribute('target')));
            if ($target !== '' && !in_array($target, ['_blank', '_self'], true)) {
                $el->removeAttribute('target');
            }
            if ($el->getAttribute('target') === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        if ($el->hasAttribute('style')) {
            // 只保留 text-align 声明，其余声明（颜色/背景/定位等）一律丢弃
            $align = '';
            foreach (explode(';', $el->getAttribute('style')) as $decl) {
                $decl = trim($decl);
                if ($decl === '' || strpos($decl, ':') === false) {
                    continue;
                }
                [$prop, $val] = array_map('trim', explode(':', $decl, 2));
                if (strtolower($prop) === 'text-align' && preg_match('/^(left|center|right|justify)$/i', $val)) {
                    $align = strtolower($val);
                }
            }
            if ($align !== '') {
                $el->setAttribute('style', 'text-align:' . $align . ';');
            } else {
                $el->removeAttribute('style');
            }
        }
    }

    private static function unwrap(\DOMElement $el): void
    {
        $parent = $el->parentNode;
        if (!$parent) {
            return;
        }
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }

    /** 只允许 http/https 与站内绝对路径 */
    private static function isSafeUrl(string $url): bool
    {
        // 去掉控制字符与空白后再判断，防止 java\nscript: 之类的混淆写法
        $probe = preg_replace('/[\x00-\x20]+/', '', $url);
        if ($probe === null || $probe === '') {
            return false;
        }
        if (preg_match('#^https?://#i', $probe)) {
            return true;
        }
        if (preg_match('#^/[^/\\\\]#', $probe)) {
            return true;
        }
        return false;
    }

    /** 解析失败时的兜底：只保留纯文本 */
    private static function fallback(string $html): string
    {
        $text = strip_tags($html);
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return nl2br(trim($text));
    }
}
