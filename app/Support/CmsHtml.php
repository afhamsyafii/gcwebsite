<?php

namespace App\Support;

final class CmsHtml
{
    public function clean(?string $html): string
    {
        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p[class|style],br,strong,b,em,i,u,s,sub,sup,blockquote,pre,code,h1,h2,h3,h4,h5,h6,ul,ol[start],li,div[class|style],span[class|style],a[href|title|rel],img[src|alt|title|width|height],table[class|style|border|cellpadding|cellspacing],caption,thead,tbody,tfoot,tr,th[colspan|rowspan|scope],td[colspan|rowspan|style],hr');
        $config->set('URI.AllowedSchemes', ['https' => true, 'http' => true, 'mailto' => true, 'tel' => true]);
        $config->set('CSS.AllowedProperties', ['text-align', 'font-weight', 'font-style', 'text-decoration', 'color', 'background-color', 'width', 'height', 'padding', 'margin', 'border', 'border-collapse']);

        return (new \HTMLPurifier($config))->purify($html ?? '');
    }
}
