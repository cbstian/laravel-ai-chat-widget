<?php

declare(strict_types=1);

namespace Cbstian\AiChat\Tests\Fixtures;

use Cbstian\AiChat\Contracts\DescribesChatLinks;
use Cbstian\AiChat\Dto\ChatLinkDescription;
use Illuminate\Contracts\Auth\Authenticatable;

class InvoiceLinkDescriber implements DescribesChatLinks
{
    public function describe(array $hrefs, Authenticatable $user, array $context): array
    {
        $descriptions = [];

        foreach ($hrefs as $href) {
            if (preg_match('#/facturas/(\d+)$#', $href, $match) === 1) {
                $descriptions[$href] = new ChatLinkDescription('Factura '.$match[1].' de <Andes>', 'Cobranzas · 10-03-2024 12:00');
            }
        }

        return $descriptions;
    }
}
