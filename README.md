# Laravel Supplier Product Sync System

A comprehensive Laravel backend system for syncing supplier product data with both API and CSV support, featuring a modern web interface and robust background processing.

## 🚀 Features

### Core Functionality
- ✅ **CSV & API Data Import** - Accept product data via CSV upload or REST API
- ✅ **Smart SKU Management** - Create new products or update existing ones based on SKU
- ✅ **Inventory Tracking** - Track incoming stock levels automatically
- ✅ **Duplicate Prevention** - Prevent duplicate SKUs across suppliers
- ✅ **Background Processing** - Queue jobs for large datasets
- ✅ **Comprehensive Validation** - Input validation with detailed error messages

### Web Interface
- 📊 **Dashboard** - Real-time sync statistics and recent activity
- 📤 **CSV Upload** - Web-based file upload with progress tracking
- ✏️ **Manual Sync** - Form-based product entry
- 📈 **Sync History** - Complete audit trail of all sync operations
- 🔍 **Detailed Views** - In-depth sync result analysis

### API Endpoints
- `POST /api/product-sync/api` - Sync products via JSON API
- `POST /api/product-sync/csv` - Upload CSV file
- `GET /api/product-sync/history` - View sync history
- `GET /api/product-sync/status/{id}` - Check sync status

## 🛠 Installation

### Prerequisites
- PHP 8.2+
- MySQL 5.7+
- Composer
- Node.js & NPM
- XAMPP/WAMP (for local development)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/laravel-supplier-product-sync.git
   cd laravel-supplier-product-sync
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database** (Update `.env` file)
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=akyacare
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Run migrations and seeders**
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Build frontend assets**
   ```bash
   npm run build
   ```

7. **Start the development server**
   ```bash
   php artisan serve
   ```

8. **Access the application**
   - Web Interface: http://127.0.0.1:8000/product-sync
   - API Base URL: http://127.0.0.1:8000/api

## 📖 Usage

### Web Interface
Visit `http://127.0.0.1:8000/product-sync` to access the dashboard where you can:
- View sync statistics and recent activity
- Upload CSV files for bulk product import
- Manually add products through forms
- Browse complete sync history

### Command Line
```bash
# Sync all suppliers (dry run)
php artisan sync:supplier-products --dry-run

# Sync specific supplier from CSV
php artisan sync:supplier-products --supplier=TECH001 --csv=path/to/file.csv

# Sync from API URL
php artisan sync:supplier-products --supplier=TECH001 --url=https://api.supplier.com/products

# View help
php artisan sync:supplier-products --help
```

### API Usage
```bash
# Sync products via API
curl -X POST http://127.0.0.1:8000/api/product-sync/api \
  -H "Content-Type: application/json" \
  -d '{
    "supplier_code": "TECH001",
    "products": [
      {
        "sku": "PRODUCT-001",
        "name": "Sample Product",
        "price": 99.99,
        "incoming_stock": 50
      }
    ]
  }'
```

## 📁 Project Structure

```
├── app/
│   ├── Http/Controllers/
│   │   ├── Api/ProductSyncController.php
│   │   └── ProductSyncController.php
│   ├── Jobs/ProcessSupplierProductSync.php
│   ├── Models/
│   │   ├── Product.php
│   │   ├── ProductSync.php
│   │   └── Supplier.php
│   └── Services/ProductSyncService.php
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/views/product-sync/
└── storage/app/sample_products.csv
```

## 🧪 Sample Data

The system includes sample suppliers and products:
- **TechSupply Co.** (TECH001)
- **Electronics Hub** (ELEC002)
- **Global Parts Ltd.** (GLOB003)
- **Quality Components** (QUAL004)

Sample CSV file available at `storage/app/sample_products.csv`

## 🔧 Technical Features

### Database Schema
- **Suppliers**: Company information and contact details
- **Products**: SKU, pricing, stock levels, and metadata
- **Product Syncs**: Audit trail with detailed metrics

### Queue Jobs
- Background processing for large datasets
- Configurable retry logic and error handling
- Real-time progress tracking

### Validation
- Comprehensive input validation
- Detailed error messages
- Edge case handling (duplicates, missing data)

## 📊 Testing

All core requirements have been thoroughly tested:
- ✅ CSV and API data acceptance
- ✅ SKU-based create/update logic
- ✅ Incoming stock tracking
- ✅ Duplicate SKU prevention
- ✅ Command line automation
- ✅ Comprehensive validation

## 🏗 Architecture

Built following Laravel best practices:
- **Service Layer Pattern** for business logic
- **Repository Pattern** for data access
- **Queue Jobs** for background processing
- **Comprehensive Validation** for data integrity
- **Error Logging** for debugging and monitoring

---

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
