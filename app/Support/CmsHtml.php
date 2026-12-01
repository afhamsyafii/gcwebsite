<?php

namespace App\Support;

final class CmsHtml
{
    public function clean(?string $html): string
    {
        return $this->purifier(false)->purify($html ?? '');
    }

    public function cleanPage(?string $html): string
    {
        return $this->purifier(true)->purify($html ?? '');
    }

    public function cleanProfile(?string $html): string
    {
        return $this->purifier(false, true)->purify($html ?? '');
    }

    public function cleanArticle(?string $html): string
    {
        return $this->purifier(false, article: true)->purify($html ?? '');
    }

    private function purifier(bool $page, bool $profile = false, bool $article = false): \HTMLPurifier
    {
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('URI.AllowedSchemes', ['https' => true, 'http' => true, 'mailto' => true, 'tel' => true]);

        $elements = 'p[class|style],br,strong,b,em,i,u,s,sub,sup,blockquote,pre,code,h1,h2,h3,h4,h5,h6,ul,ol[start],li,div[class|style],span[class|style],a[href|title|rel],img[src|alt|title|width|height],table[class|style|border|cellpadding|cellspacing],caption,thead,tbody,tfoot,tr,th[colspan|rowspan|scope],td[colspan|rowspan|style],hr';
        $properties = ['text-align', 'font-weight', 'font-style', 'text-decoration', 'color', 'background-color', 'width', 'height', 'padding', 'margin', 'border', 'border-collapse'];

        if ($page) {
            $elements = 'p[class|style],br,strong,b,em,i,u,s,del,sub,sup,blockquote[style],pre,code,h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],ul[style],ol[start|style],li[style],div[class|style],span[class|style],a[href|title|rel],img[src|alt|title|width|height|style],figure[class|style],figcaption[style],table[class|style|border|cellpadding|cellspacing],caption[style],thead,tbody,tfoot,tr[style],th[colspan|rowspan|scope|style],td[colspan|rowspan|style],hr[style]';
            array_push($properties, 'font-family', 'font-size', 'line-height', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom', 'padding-left', 'padding-right', 'padding-top', 'padding-bottom', 'float', 'vertical-align', 'list-style-type', 'border-width', 'border-style', 'border-color');
            $config->set('Attr.AllowedClasses', ['image', 'align-left', 'align-center', 'align-right', 'text-start', 'text-center', 'text-end', 'table', 'table-bordered', 'table-striped']);
        }

        if ($profile) {
            $elements = 'p,br,strong,b,em,i,ul,ol,li,blockquote,a[href|title]';
        }

        if ($article) {
            $config->set('Attr.EnableID', true);
            $elements .= ',*[id]';
        }

        $config->set('HTML.Allowed', $elements);
        $config->set('CSS.AllowedProperties', $properties);

        if ($page) {
            $definition = $config->getHTMLDefinition(true);
            $definition->addElement('figure', 'Block', 'Flow', 'Common');
            $definition->addElement('figcaption', 'Block', 'Flow', 'Common');

            $css = $config->getCSSDefinition();
            $css->info['font-size'] = new class extends \HTMLPurifier_AttrDef
            {
                public function validate($value, $config, $context)
                {
                    if (! preg_match('/^([0-9]{1,3}(?:\.[0-9]{1,2})?)(px|pt|em|rem|%)$/iD', trim($value), $parts)) {
                        return false;
                    }

                    $limits = ['px' => [8, 96], 'pt' => [6, 72], 'em' => [0.5, 6], 'rem' => [0.5, 6], '%' => [50, 600]];
                    $unit = strtolower($parts[2]);
                    [$min, $max] = $limits[$unit];

                    return $parts[1] >= $min && $parts[1] <= $max ? $parts[1].$unit : false;
                }
            };
            $css->info['line-height'] = new class extends \HTMLPurifier_AttrDef
            {
                public function validate($value, $config, $context)
                {
                    $value = strtolower(trim($value));
                    if ($value === 'normal') {
                        return $value;
                    }

                    return preg_match('/^[0-9](?:\.[0-9]{1,2})?$/D', $value) && $value >= 1 && $value <= 3 ? $value : false;
                }
            };
        }

        return new \HTMLPurifier($config);
    }
}
