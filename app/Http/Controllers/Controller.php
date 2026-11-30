<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function restrictsByPenyedia($user = null): bool
    {

        if($user == null){
            $user = request()->user();
        }

        // return true;
        return $user && $user->penyedia_id && optional($user->penyedia)->jenis === 'penyedia';
    }

    protected function applyPenyediaScope($query, $user = null)
    {

        // print_r(json_decode(json_encode($user->penyedia)));exit;

        if($user == null){
            $user = request()->user();
        }
// print_r(json_decode(json_encode($user->penyedia)));exit;


        
        if ($this->restrictsByPenyedia($user)) {
            // print_r(json_decode(json_encode($user->penyedia)));exit;
            $query->where('penyedia_id', $user->penyedia_id);
        }
        return $query;
    }
}
