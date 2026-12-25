<?php

namespace App\Controllers;

/** Used by Docker to know when the app is ready. Reveals nothing private. */
class Health extends BaseController
{
    public function index()
    {
        try {
            db_connect()->query('SELECT 1');
        } catch (\Throwable) {
            return $this->json(['status' => 'database unavailable'], 503);
        }

        return $this->json(['status' => 'ok']);
    }
}
