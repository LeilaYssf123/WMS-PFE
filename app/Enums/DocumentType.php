<?php

namespace App\Enums;

enum DocumentType: string
{
    case BON_RECEPTION = 'BON_RECEPTION';
    case BON_LIVRAISON = 'BON_LIVRAISON';
    case ARTICLE_LABEL = 'ARTICLE_LABEL';
    case PACKAGE_LABEL = 'PACKAGE_LABEL';
    case INVENTORY_REPORT = 'INVENTORY_REPORT';
    case STOCK_ADJUSTMENT = 'STOCK_ADJUSTMENT';
}