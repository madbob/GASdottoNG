<?php

namespace App\Singletons;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NodesClient
{
    public function getList()
    {
        return Cache::remember('remote_nodes_list', 60 * 60 * 24, function() {
            $ret = [];
            $url = sprintf('%s/api/suppliers', config('gasdotto.remote_index.nodes.url'));

            while($url) {
                $response = Http::get($url);
                $ret = array_merge($ret, $response->json('data', []));
                $url = $response->json('meta.next', null);
            }

            return $ret;
        });
    }
}
