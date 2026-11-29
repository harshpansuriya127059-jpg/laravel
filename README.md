# Restaurant Table Management System (TableOps)

A Laravel 13 web application for maintaining restaurant floor tables **without any database** — all table records are stored in a JSON file (`storage/app/tables.json`) with file-based sessions and cache (`SESSION_DRIVER=file`, `CACHE_STORE=file`).

## Features

- **Database-Free Persistence**: Table records are stored in `storage/app/tables.json` and customer reservations/bills are stored in `storage/app/bills.json` using atomic file locking (`flock`), with 12 sample tables initialized on first load.
- **Dedicated Pages**:
  - `/` (`tables.index`) — Floor overview, KPI summary cards, List & Floor Card views, quick Reserve/Bill links, and multi-criteria filtering.
  - `/tables/create` (`tables.create`) — Add a new table with preset capacity/section chips and status selector.
  - `/tables/{id}` (`tables.show`) — Detailed table view with one-click status updates and reservation/bill history.
  - `/tables/{id}/edit` (`tables.edit`) — Edit an existing table record.
  - `/tables/{id}/delete` (`tables.delete`) — Confirmation page before permanently deleting a table.
  - `/reserve` & `/tables/{id}/reserve` — Reserve an available table with customer details and generate an itemized bill in the customer's name.
  - `/bills` & `/bills/{id}` — Complete bills ledger (with all customer, table, item, and payment data) and printable customer invoice view.
- **Validation**:
  - Case-insensitive unique table numbers (validated on create and edit, excluding self).
  - Positive whole-number seating capacity (`>= 1`).
  - Required location/section and allowed statuses (`available`, `reserved`, `occupied`).
- **Filtering & Sorting**:
  - Filter by **Status** (`available`, `reserved`, `occupied`).
  - Filter by **Seating Capacity** (`Exact (=)` or `At least (≥)`) and quick-seat pills.
  - Filter by **Location / Section** and free-text search, plus sorting options.

## Running Locally

Start the built-in Laravel development server:

```bash
php artisan serve
```

Then open `http://127.0.0.1:8000` in your browser.

## Running Tests

```bash
php artisan test
```
