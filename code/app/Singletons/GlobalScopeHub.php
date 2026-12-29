<?php

namespace App\Singletons;

use Illuminate\Support\Facades\Auth;

use App\Gas;
use App\Role;
use App\User;

class GlobalScopeHub
{
    private $has_many_gas = false;

    private $enabled_global_scopes = true;

    private $gas_id = null;

    private $gas = null;

    private $assignableUsers = [];

    public function __construct()
    {
        $this->has_many_gas = Gas::count() > 1;
    }

    public function hubRequired()
    {
        return $this->has_many_gas;
    }

    public function enable(bool $active)
    {
        $this->enabled_global_scopes = $active;
    }

    public function enabled(): bool
    {
        return $this->enabled_global_scopes;
    }

    public function setGas($gas_id)
    {
        if (is_object($gas_id)) {
            $this->gas_id = $gas_id->id;
            $this->gas = $gas_id;
        }
        else {
            $this->gas_id = $gas_id;
            $this->gas = Gas::find($this->gas_id);
        }
    }

    public function getGas()
    {
        return $this->gas_id;
    }

    public function getGasObj()
    {
        return $this->gas;
    }

    /*
        Questa funzione permette di eseguire una determinata funzione con o
        senza il global scope per il GAS attuale, a seconda della condizione
        passata come parametro
    */
    public function executedForAll($condition, $function)
    {
        if ($condition) {
            $this->enable(false);
        }

        $ret = $function();

        if ($condition) {
            $this->enable(true);
        }

        return $ret;
    }

    /**
     * Per recuperare un utente che possa essere assegnato ad un task.
     * Se sono nel contesto di una sessione web prendo sempre l'utente
     * attualmente autenticato, ma quando sono nel contesto di un comando
     * eseguito via CLI devo trovare un utente conforme (in base al ruolo).
     * L'utente così determinato viene salvato in una variabile locale, affinché
     * successive richieste restituiscano sempre lo stesso utente
     */
    public function assignableUser(string $required_permission): User
    {
        $gas = $this->getGasObj();
        if (!$gas) {
            $gas = currentAbsoluteGas();
        }

        $gas_id = $gas->id;

        if (!isset($this->assignableUsers[$gas_id][$required_permission])) {
            $currentuser = Auth::user();
            if (!$currentuser) {
                $currentuser = Role::allUsersWhoCan($required_permission, $gas)->random();
            }

            $this->assignableUsers[$gas_id][$required_permission] = $currentuser;
        }

        return $this->assignableUsers[$gas_id][$required_permission];
    }
}
