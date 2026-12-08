<?php

namespace App\Shared\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Shared\Http\ApiResponse;

abstract class ApiController extends Controller
{
    use ApiResponse;
}
