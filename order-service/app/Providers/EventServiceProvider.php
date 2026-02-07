<?php

namespace App\Providers;

use App\Events\OrderCreated;
use App\Listeners\PublishOrderToRabbitMQ;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderCreated::class => [
            PublishOrderToRabbitMQ::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
