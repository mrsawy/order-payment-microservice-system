<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Shared\Events\OrderCreatedEvent;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class PublishOrderCreatedEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function handle(): void
    {
        try {
            // Create shared event
            $event = new OrderCreatedEvent(
                orderId: $this->order->id,
                userId: $this->order->user_id,
                orderNumber: $this->order->order_number,
                total: (float) $this->order->total,
                createdAt: $this->order->created_at->toIso8601String()
            );

            // Publish to RabbitMQ
            $connection = new AMQPStreamConnection(
                config('queue.connections.rabbitmq.hosts.0.host'),
                config('queue.connections.rabbitmq.hosts.0.port'),
                config('queue.connections.rabbitmq.hosts.0.user'),
                config('queue.connections.rabbitmq.hosts.0.password')
            );

            $channel = $connection->channel();

            // Declare exchange
            $channel->exchange_declare('orders', 'topic', false, true, false);

            // Create message
            $msg = new AMQPMessage(
                $event->toJson(),
                ['content_type' => 'application/json']
            );

            // Publish message
            $channel->basic_publish($msg, 'orders', 'order.created');

            Log::info('Order created event published to RabbitMQ', [
                'order_id' => $this->order->id,
                'order_number' => $this->order->order_number
            ]);

            $channel->close();
            $connection->close();
        } catch (\Exception $e) {
            Log::error('Failed to publish order created event to RabbitMQ', [
                'order_id' => $this->order->id,
                'error' => $e->getMessage()
            ]);
            throw $e; // Re-throw to mark job as failed
        }
    }
}
