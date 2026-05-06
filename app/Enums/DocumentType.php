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

    case PICKING_LIST = 'PICKING_LIST';
    case CUSTOMER_ORDER_SUMMARY = 'CUSTOMER_ORDER_SUMMARY';

    public function label(): string
    {
        return match ($this) {
            self::BON_RECEPTION => 'Bon de réception',
            self::BON_LIVRAISON => 'Bon de livraison',
            self::ARTICLE_LABEL => 'Étiquette article',
            self::PACKAGE_LABEL => 'Étiquette colis',
            self::INVENTORY_REPORT => 'Rapport inventaire',
            self::STOCK_ADJUSTMENT => 'Ajustement stock',
            self::PICKING_LIST => 'Liste de picking',
            self::CUSTOMER_ORDER_SUMMARY => 'Résumé commande client',
        };
    }

    public function isCritical(): bool
    {
        return in_array($this, [
            self::PACKAGE_LABEL,
            self::BON_LIVRAISON,
        ], true);
    }
}