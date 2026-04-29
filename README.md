# Service Booking API - Laravel 12

A RESTful API for a service booking system built with Laravel 12.

## Features

- User authentication (register/login/logout)
- Service provider profiles
- Service management (CRUD)
- Availability scheduling
- Booking system with conflict prevention
- Available slots generation
- Booking cancellation

## Technical Decisions

### Database Design
- **Normalized Schema**: Separate tables for providers, services, availabilities, and bookings
- **Indexing**: Strategic indexes on frequently queried columns (foreign keys, dates)
- **Constraints**: Database-level unique constraints to prevent duplicate entries

### Slot Generation Algorithm
- Generates time slots based on provider availability and service duration
- Filters out already booked slots using overlap detection
- Handles edge cases like exact slot boundaries

### Concurrency Prevention
- Uses database transactions with `lockForUpdate()` to prevent race conditions
- Double-checks availability before creating bookings

### Performance Optimizations
- Eager loading to prevent N+1 queries
- Pagination for list endpoints
- Indexed columns for faster date range queries

## Setup Instructions

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0+
- Laravel 12

### Installation

1. Clone the repository
```bash
git clone <repository-url>
cd service-booking-api