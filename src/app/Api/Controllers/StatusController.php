<?php

namespace App\Api\Controllers;

class StatusController extends ApiController
{
    /**
     * Indicates that the service has started up correctly and is ready to accept requests.
     */
    public function status()
    {
        return $this->success();
    }
}
