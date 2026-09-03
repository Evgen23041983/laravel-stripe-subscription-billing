<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\PartnerHashServiceInterface;
use App\Traits\LogsTrait;
use Illuminate\Http\Request;

class PartnerHashController extends Controller
{
    use LogsTrait;

    protected PartnerHashServiceInterface $partnerHashService;

    public function __construct(PartnerHashServiceInterface $partnerHashService)
    {
        $this->partnerHashService = $partnerHashService;
    }

    public function createApi(Request $request)
    {
        return $this->partnerHashService->createApi($request);
    }
}
