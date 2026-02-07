<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Jobs\PublishOrderCreatedEvent;

class PublishOrderToRabbitMQ
{
    public function handle(OrderCreated $event): void
    {
        PublishOrderCreatedEvent::dispatch($event->order);
    }
}
