<?php
namespace App\Http\Controllers;

use App\Models\CorporateRevision;

class CorporateController extends Controller
{
    public function __invoke()
    {
        return response()->json(['data'=>CorporateRevision::content()])->header('Cache-Control','no-store');
    }
}
