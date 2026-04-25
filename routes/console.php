<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('app:about-api', function () {
    $this->comment('Laravel API boilerplate with JWT auth, RBAC, PostgreSQL, and Redis cache.');
})->purpose('Display a short project summary');
