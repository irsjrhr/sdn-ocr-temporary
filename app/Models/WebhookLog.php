<?php

namespace App\Models;

use Illuminate\Support\Fluent;

class WebhookLog extends Fluent
{
    public function update(array $attributes = []): bool
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[$key] = $value;
        }

        return true;
    }
}
