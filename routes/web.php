<?php

use HardikSolanki\CallRail\Http\CallsPage;
use Illuminate\Support\Facades\Route;

Route::get('/', CallsPage::class)->name('callrail.calls');
