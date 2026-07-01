<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/me', static fn (\Illuminate\Http\Request $request) => $request->user());

