<?php

namespace App\Parameters\Config;

class OrderShippingIncludeProductsSummary extends Config
{
    public function identifier()
    {
        return 'orders_shipping_products_summary';
    }

    public function type()
    {
        return 'boolean';
    }

    public function default()
    {
        return 1;
    }
}
