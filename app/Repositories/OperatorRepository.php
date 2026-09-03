<?php

namespace App\Repositories;

use App\Repositories\Interfaces\OperatorRepositoryInterface;
use Illuminate\Support\Facades\DB;

class OperatorRepository implements OperatorRepositoryInterface
{
    /**
     * @param $code
     * @return array|null
     */
    public function getOperatorData($code): ?array
    {
        return DB::table('operators')
            ->where('code', '=', $code)
            ->select(DB::raw('
            operators.id as operatorId,
            operators.id_operators_type as operatorTypeId,
            operators.price as price,
            operators.name as operatorName
            '))
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();
    }

    /**
     * @return array|null
     */
    public function  selectOperatorsData(): ?array
    {
        return DB::table('operators')
            ->select(DB::raw('
            operators.name as name,
            operators.code as code,
            operators_type.operator_type as type'))
            ->join('operators_type', 'operators.id_operators_type', '=', 'operators_type.id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->toArray();
    }

    public function getOperatorTypeId(mixed $sessionId)
    {
        return DB::table('operators')
            ->join('delivery_charge_smses_ot', 'operators.id', '=', 'delivery_charge_smses_ot.id_operator_code')
            ->join('operators_type', 'operators.id_operators_type', '=', 'operators_type.id')
            ->where('delivery_message_smses_ot.session_id', '=', $sessionId)
            ->value('operators_type.operator_type');
    }

    public function getOperatorIdByCode($code)
    {
        return DB::table('operators')
            ->where('code', '=', $code)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();
    }

    public function getOperatorIdById($id)
    {
        return DB::table('operators')
            ->where('id', '=', $id)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();
    }

    /**
     * id_operator_code in delivery_charge_smses_sbs is NOT NULL + FK to
     * operators(id). The Stripe flow has no real telco operator, so we
     * find/create one placeholder "Stripe" row to satisfy the constraint.
     *
     * @return int
     */
    public function getOrCreateStripeOperatorId(): int
    {
        $id = DB::table('operators')->where('name', '=', 'Stripe')->value('id');

        return $id ?? DB::table('operators')->insertGetId([
            'name' => 'Stripe',
            'code' => 0,
            'type' => 'stripe',
        ]);
    }



}
