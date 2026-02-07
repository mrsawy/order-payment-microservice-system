<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Illuminate\Support\Facades\Log;

class ConsumeOrderEvents extends Command
{
    protected $signature = 'rabbitmq:consume-orders';
    protected $description = 'Consume order events from RabbitMQ';

    public function handle()
    {
        $this->info('Starting to consume order events...');

        try {
            $connection = new AMQPStreamConnection(
                config('queue.connections.rabbitmq.hosts.0.host'),
                config('queue.connections.rabbitmq.hosts.0.port'),
                config('queue.connections.rabbitmq.hosts.0.user'),
                config('queue.connections.rabbitmq.hosts.0.password')
            );

            $channel = $connection->channel();
        } catch (\Exception $e) {
            $this->error('Failed to connect to RabbitMQ: ' . $e->getMessage());
            Log::error('RabbitMQ connection failed', ['error' => $e->getMessage()]);
            return 1;
        }

        // Declare exchange
        $channel->exchange_declare('orders', 'topic', false, true, false);

        // Declare queue
        $channel->queue_declare('payment_service_orders', false, true, false, false);

        // Bind queue to exchange
        $channel->queue_bind('payment_service_orders', 'orders', 'order.created');

        $callback = function ($msg) {
            try {
                $data = json_decode($msg->body, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \Exception('Invalid JSON: ' . json_last_error_msg());
                }

                if (!isset($data['order_id']) || !isset($data['order_number']) || !isset($data['total'])) {
                    throw new \Exception('Missing required fields in message');
                }

                $this->info('Received order created event:');
                $this->info('Order ID: ' . $data['order_id']);
                $this->info('Order Number: ' . $data['order_number']);
                $this->info('Total: $' . $data['total']);

                Log::info('Payment service received order created event', $data);

                // Here you can add logic like:
                // - Send payment reminder email
                // - Create payment invoice
                // - etc.

                $msg->ack();
            } catch (\Exception $e) {
                Log::error('Error processing order event', [
                    'error' => $e->getMessage(),
                    'message_body' => $msg->body
                ]);
                $this->error('Error processing message: ' . $e->getMessage());
                // Reject message and don't requeue if it's a format error
                $msg->nack(false, false);
            }
        };

        $channel->basic_consume('payment_service_orders', '', false, false, false, false, $callback);

        $this->info('Waiting for messages. To exit press CTRL+C');

        try {
            while ($channel->is_consuming()) {
                $channel->wait();
            }
        } catch (\Exception $e) {
            $this->error('Error during consumption: ' . $e->getMessage());
            Log::error('RabbitMQ consumption error', ['error' => $e->getMessage()]);
        } finally {
            $channel->close();
            $connection->close();
        }

        return 0;
    }
}
