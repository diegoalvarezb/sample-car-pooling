# Car Pooling Service

A high-performance car pooling service built with Laravel and Octane, designed to efficiently manage car availability and group assignments for ride-sharing operations.

## Architecture Overview

### Technology Stack

- **Framework**: Laravel 12 with Laravel Octane
- **Server**: Swoole (via Laravel Octane)
- **Storage**: Swoole Tables (in-memory, shared across workers)
- **Language**: PHP 8.2+

### Key Architectural Decisions

#### 1. Laravel Octane with Swoole

The service uses **Laravel Octane** with **Swoole** as the application server, providing:

- **Persistent Application**: The application stays in memory between requests, eliminating bootstrap overhead
- **Concurrent Request Handling**: Swoole's event-driven architecture allows handling multiple requests concurrently
- **Shared Memory Storage**: Swoole Tables provide fast, thread-safe in-memory storage shared across all workers

This addresses scalability concerns by:
- Eliminating the need for external cache/database for state management
- Providing sub-millisecond response times for in-memory operations
- Supporting high concurrency (10^4 - 10^5 cars/groups as per requirements)

#### 2. Storage Architecture

The service uses **Swoole Tables**, which are:

- **In-memory**: Stored in shared memory, accessible by all worker processes
- **Thread-safe**: Atomic operations ensure data consistency
- **High-performance**: O(1) access time for reads/writes
- **Persistent**: Data persists across requests within the same worker lifecycle

**Storage Tables**:
- `cars`: Car definitions and available seats
- `groups`: Registered groups and their people count
- `waiting_queue`: Groups waiting for car assignment
- `people_counter`: Optimized counter for quick queue lookups
- `journeys`: Active journey assignments (group_id → car_id)

#### 3. Performance Optimizations

1. **Binary Search for Car Selection**: Uses binary search on sorted availability map for O(log n) car finding
2. **Ordered Availability Map**: Cars sorted by available seats (descending) for optimal allocation
3. **People Counter Index**: Fast lookup to determine if groups can be allocated without iterating entire queue
4. **Minimal Data Structures**: Only essential data stored, reducing memory footprint

#### 4. Scalability Approach

The solution is designed to handle **10^4 to 10^5 cars and waiting groups** efficiently:

- **Memory Efficiency**: Swoole Tables are pre-allocated with fixed sizes (1M entries per table)
- **Algorithm Efficiency**:
  - Car finding: O(log n) with binary search
  - Queue processing: O(n) but optimized with early termination
  - State updates: O(1) for individual operations
- **Concurrent Processing**: Multiple workers handle requests simultaneously
- **No External Dependencies**: No database queries or cache network calls

## API Endpoints

### GET /status

Health check endpoint indicating service readiness.

**Response**: `200 OK`

### PUT /cars

Loads the list of available cars and resets application state.

**Request Body**:
```json
[
  { "id": 1, "seats": 4 },
  { "id": 2, "seats": 6 }
]
```

**Response**: `200 OK`

### POST /journey

Registers a group requesting a journey.

**Request Body**:
```json
{
  "id": 1,
  "people": 4
}
```

**Response**: `200 OK` or `202 Accepted`

### POST /dropoff

Removes a group from the system (whether traveling or waiting).

**Request Body** (form-urlencoded): `ID=1`

**Response**: `200 OK` or `204 No Content`

### POST /locate

Returns the car assigned to a group, or indicates they're waiting.

**Request Body** (form-urlencoded): `ID=1`

**Response**:
- `200 OK` with car JSON if assigned
- `204 No Content` if waiting
- `404 Not Found` if group doesn't exist

## Logging and Observability

The service includes structured logging focused on the **business logic layer** (services), where the core operations happen:

### Business Events (Service Layer)
- Journey requests and assignments
- Car allocations and updates
- Dropoff processing
- Queue operations
- State resets (car loading)

### Performance Metrics
- Operation timing (car finding, allocation, queue processing)
- Request duration for key operations
- Queue size and allocation statistics

### Error Tracking
- Global exception logging with full context (via exception handler)
- Business logic errors
- Validation failures

### Log Levels
- **INFO**: Important business operations (journey assignments, dropoffs, state changes)
- **DEBUG**: Detailed operation information (car finding, queue processing, allocations)
- **WARNING**: Business rule violations (duplicate groups, already assigned journeys)
- **ERROR**: Exceptions and failures (captured globally)

### Logging Strategy
Logging is intentionally placed at the **service layer** rather than controllers to:
- Focus on business logic events rather than HTTP request/response details
- Reduce log noise while maintaining observability
- Keep controllers thin and focused on orchestration
- Ensure all business operations are logged regardless of entry point

All logs include structured context (group_id, car_id, people count, durations, etc.) for easy querying and analysis.

## Running the Service

### Using Makefile (Recommended)

The project includes a Makefile with convenient commands for development and production:

```bash
# Show all available commands
make help

# Start development server with live-reload (Docker)
make dev

# SSH into the development container (for manual debugging)
make ssh

# View development logs
make logs

# Stop development server
make stop

# Run test suite
make test

# Build production image
make build

# Run production container
make run

# Clean up containers and volumes
make clean
```

The development server runs on port `9091` by default.

### Docker (Manual)

The service includes a Dockerfile for containerized deployment. The exposed port is `9091`.

```bash
# Development
docker build --target dev -t car-pooling-challenge:dev .
docker run -p 9091:9091 car-pooling-challenge:dev

# Production
docker build --target prod -t car-pooling-challenge:latest .
docker run -p 9091:9091 car-pooling-challenge:latest
```

## Testing

Run the test suite:

```bash
# Using Makefile (recommended)
make test

# Or manually
make ssh
php artisan test
```

The test suite includes:
- Unit tests for core algorithms
- E2E tests for API endpoints

## Production Readiness

### Current State

✅ **Implemented**:
- Structured logging with context
- Exception handling and error reporting
- Performance monitoring (duration tracking)
- Health check endpoint
- Scalable architecture (Octane + Swoole Tables)

### Recommendations for Production

1. **Monitoring & Alerting**
   - Integrate with APM tools (New Relic, Datadog, etc.)
   - Set up alerts for error rates, response times, queue sizes
   - Monitor memory usage and worker health

2. **Log Aggregation**
   - Send logs to centralized system (ELK, Loki, CloudWatch)
   - Configure log retention policies
   - Set up log-based alerts

3. **Metrics Collection**
   - Expose Prometheus metrics endpoint
   - Track: request rate, latency, queue size, car utilization
   - Monitor worker process health

4. **High Availability**
   - Run multiple Octane instances behind load balancer
   - Consider Redis for shared state if multi-instance deployment needed
   - Implement graceful shutdown handling

5. **Rate Limiting**
   - Add rate limiting middleware for API protection
   - Configure per-endpoint limits based on expected load

6. **Request Validation**
   - Already implemented with custom validation
   - Consider adding request size limits

7. **Documentation**
   - API documentation (OpenAPI/Swagger)
   - Architecture diagrams
   - Runbook for operations

8. **Security**
   - Add authentication/authorization if needed
   - Implement request signing for internal services
   - Rate limiting and DDoS protection

9. **Performance Tuning**
   - Tune Swoole worker count based on CPU cores
   - Monitor and adjust table sizes based on actual usage
   - Profile and optimize hot paths

10. **Disaster Recovery**
    - Implement state persistence mechanism if needed
    - Backup/restore procedures
    - Health check integration with orchestration

## Performance Characteristics

- **Car Finding**: O(log n) using binary search on sorted availability map
- **Journey Assignment**: O(1) for direct assignment, O(n) for queue processing (optimized with early termination)
- **State Updates**: O(1) for individual operations
- **Memory**: Pre-allocated tables, predictable memory usage
- **Concurrency**: Handles multiple requests concurrently via Swoole workers

## Design Decisions

### Why Swoole Tables instead of SQLite/Cache?

- **Performance**: In-memory access is orders of magnitude faster
- **Concurrency**: Thread-safe operations without locking overhead
- **Simplicity**: No external dependencies, no network calls
- **Scalability**: Shared memory across workers enables efficient state sharing

### Why Binary Search for Car Finding?

- **Efficiency**: O(log n) vs O(n) linear search
- **Optimal Allocation**: Sorted by available seats ensures best-fit allocation
- **Scalability**: Performance doesn't degrade significantly with large car counts

### Why Separate Tables for Different Data?

- **Isolation**: Clear separation of concerns
- **Performance**: Optimized data structures for each use case
- **Maintainability**: Easier to reason about and debug

## License

This project is part of a coding challenge and is not intended for production use without additional hardening.
