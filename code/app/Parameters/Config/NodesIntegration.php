<?php

namespace App\Parameters\Config;

class NodesIntegration extends Config
{
    public function identifier()
    {
        return 'nodes_integration';
    }

    public function type()
    {
        return 'boolean';
    }

    public function default()
    {
        return 0;
    }
}
