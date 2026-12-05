<?php

namespace App\Singletons;

class ReduxBoost
{
    private $redux = [];

    public function add($aggregate)
    {
        if (!$this->has($aggregate)) {
            foreach($aggregate->orders as $order) {
                if (!$order->involvedModifiers(true)->isEmpty()) {
                    $this->redux[$aggregate->id] = $aggregate->reduxData();
                    break;
                }
            }
        }
    }

    public function has($aggregate)
    {
        return isset($this->redux[$aggregate->id]);
    }

    public function get($aggregate)
    {
        return $this->redux[$aggregate->id];
    }

    public function flush($aggregate)
    {
        if ($this->has($aggregate)) {
            unset($this->redux[$aggregate->id]);
        }
    }
}
