# Order Payment System

A microservices-based order and payment management system built with Laravel and RabbitMQ.

## 🏗️ Architecture

Three microservices communicating via RabbitMQ:
- **Auth Service** (Port 8000) - User authentication (JWT)
- **Order Service** (Port 8001) - Order management
- **Payment Service** (Port 8002) - Payment processing with multiple gateways

**Communication**: Event-driven via RabbitMQ. Order Service publishes events → Payment Service consumes them.

## 🚀 Setup Instructions

### Docker (Recommended)

1. **Optional**: Create `.env` file with MySQL credentials (or use defaults):
   ```env
   AUTH_DB_DATABASE=auth_db
   AUTH_DB_USERNAME=auth_user
   AUTH_DB_PASSWORD=auth_password
   ORDER_DB_DATABASE=order_db
   ORDER_DB_USERNAME=order_user
   ORDER_DB_PASSWORD=order_password
   PAYMENT_DB_DATABASE=payment_db
   PAYMENT_DB_USERNAME=payment_user
   PAYMENT_DB_PASSWORD=payment_password
   ```

2. **Start all services**:
   ```bash
   docker-compose up --build
   ```

3. **Access services**:
   - RabbitMQ Management: http://localhost:15672 (guest/guest)
   - Auth Service: http://localhost:8000
   - Order Service: http://localhost:8001
   - Payment Service: http://localhost:8002

### Local Development

1. Start RabbitMQ: `docker-compose up -d rabbitmq`

2. Setup each service:
   ```bash
   cd [service-name]
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate
   ```

3. Configure `.env` files with MySQL and RabbitMQ credentials

4. Start services: `composer dev` (from root) or individually

## 💳 Payment Gateway Extensibility

The system uses a **Factory Pattern** with interface-based design for easy gateway extension.

### Architecture

```
PaymentGatewayInterface → PaymentGatewayFactory → Concrete Gateways
```

### Adding a New Gateway

1. **Create gateway class** in `payment-service/app/Services/PaymentGateways/`:
   ```php
   <?php
   namespace App\Services\PaymentGateways;
   
   class NewGateway implements PaymentGatewayInterface
   {
       public function processPayment(float $amount, array $details): array
       {
           // Your payment logic here
           return [
               'success' => true,
               'transaction_id' => 'GATEWAY-' . uniqid(),
               'message' => 'Payment processed',
               'gateway_response' => []
           ];
       }
       
       public function getName(): string
       {
           return 'new_gateway';
       }
   }
   ```

2. **Register in `PaymentGatewayFactory.php`**:
   ```php
   private static array $gateways = [
       'stripe' => StripeGateway::class,
       'paypal' => PayPalGateway::class,
       'credit_card' => CreditCardGateway::class,
       'new_gateway' => NewGateway::class,  // Add this
   ];
   ```

3. **Use it**: The gateway is now available via `PaymentGatewayFactory::create('new_gateway')`

### Requirements

- Implement `PaymentGatewayInterface`
- Return array with: `success`, `transaction_id`, `message`, `gateway_response`
- Handle errors gracefully

### Available Gateways

- `stripe` - Stripe payment processing
- `paypal` - PayPal payment processing  
- `credit_card` - Direct credit card processing

## 📋 API Endpoints

**Auth Service**: `POST /api/register`, `POST /api/login`, `GET /api/me`

**Order Service**: `GET /api/orders`, `POST /api/orders`, `GET /api/orders/{id}`, `PUT /api/orders/{id}`, `DELETE /api/orders/{id}`, `POST /api/orders/{id}/confirm`

**Payment Service**: `GET /api/payments`, `POST /api/payments`, `GET /api/payments/{id}`, `GET /api/payments/gateways/available`, `GET /api/payments/check-order/{orderId}`, `GET /api/payments/check-successful/{orderId}`

## 🔄 Event Flow

1. Order created → `OrderCreated` event fired
2. Listener → Queues `PublishOrderCreatedEvent` job
3. Queue worker → Publishes to RabbitMQ (`orders` exchange, `order.created` routing key)
4. Payment Service consumer → Receives and processes event

**Message Format**:
```json
{
  "order_id": 1,
  "user_id": 1,
  "order_number": "ORD-ABC123",
  "total": 99.99,
  "created_at": "2024-01-01T12:00:00Z"
}
```

## 📝 Notes & Assumptions

### Design Decisions

- **Separate databases** per service for isolation
- **Event-driven** communication via RabbitMQ
- **Queue-based** job processing for reliability
- **Factory pattern** for payment gateway extensibility
- **Shared package** for common event classes

### Assumptions

- Payments only process for orders with status `confirmed`
- Current gateways simulate processing (not real API calls)
- Inter-service communication doesn't require authentication (should be added for production)
- RabbitMQ is required - services fail if unavailable

### Key Environment Variables

- **Database**: `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- **RabbitMQ**: `RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASSWORD`
- **Queue**: `QUEUE_CONNECTION` (default: `database`)

### Troubleshooting

- **Services won't start**: Check port availability, Docker status, view logs with `docker-compose logs [service]`
- **RabbitMQ issues**: Verify container health, check management UI at http://localhost:15672
- **Database issues**: Ensure MySQL containers running, verify credentials
- **Queue not processing**: Check queue workers running, verify queue configuration

## 🛠️ Development

**Tests**: `composer test`

**Migrations**: Run automatically in Docker, or `php artisan migrate` locally

**Queue Workers**: Run automatically in Docker, or `php artisan queue:work` locally

**Logs**: `docker-compose logs -f [service]` or check `storage/logs/laravel.log`

## 📄 License

MIT
