<?php

namespace App\Http\Controllers\sub;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\sub_interfaces\RebillServiceInterface;

class RebillController extends Controller
{
    protected RebillServiceInterface $rebillService;

    public function __construct(RebillServiceInterface $rebillService)
    {
        $this->rebillService = $rebillService;
    }

    public function smsRebill() {
        return $this->rebillService->smsRebill();
    }


}
