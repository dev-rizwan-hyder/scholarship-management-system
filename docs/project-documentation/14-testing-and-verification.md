# Part 14: Testing and Verification

## Test Framework

**Framework:** PHPUnit 11.5.50  
**Configuration:** `phpunit.xml`

**Test Command:**
```bash
composer test
# Or directly:
php artisan test
```

---

## Test Structure

```
tests/
  ├─ Feature/        Integration tests (feature workflows)
  └─ Unit/           Unit tests (isolated methods)
```

**Test Namespaces:**
```php
namespace Tests\Feature;
namespace Tests\Unit;
```

---

## Test Configuration (phpunit.xml)

**Test Environment:**
```xml
<env name="APP_ENV" value="testing"/>
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="MAIL_MAILER" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="SESSION_DRIVER" value="array"/>
<env name="BCRYPT_ROUNDS" value="4"/>
```

**Key Settings:**
- **Database:** SQLite in-memory (fast, ephemeral)
- **Email:** Array driver (not sent, stored in memory)
- **Queue:** Sync (jobs run immediately, not queued)
- **Session:** Array (not stored to disk)
- **Bcrypt:** 4 rounds (faster than 12 for tests)

---

## Running Tests

**Run All Tests:**
```bash
php artisan test
```

**Run Feature Tests Only:**
```bash
php artisan test --testsuite=Feature
```

**Run Unit Tests Only:**
```bash
php artisan test --testsuite=Unit
```

**Run Specific Test:**
```bash
php artisan test tests/Feature/ApplicationTest.php
```

**Run with Coverage:**
```bash
php artisan test --coverage
```

---

## Test Example

**Location:** `tests/Feature/ApplicationTest.php`

**Example Test:**
```php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Application;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    public function test_student_can_submit_application()
    {
        // Setup
        $student = User::factory()->student()->create();
        $scholarship = Scholarship::factory()->create();
        
        // Act
        $response = $this->actingAs($student)
            ->post('/student/apply', [
                'scholarship_id' => $scholarship->id,
                'documents' => [...],
            ]);
        
        // Assert
        $response->assertRedirect();
        $this->assertDatabaseHas('applications', [
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'Pending',
        ]);
    }
}
```

---

## Available Test Factories

**Location:** `database/factories/`

**Usage:**
```php
// Create single
$user = User::factory()->create();

// Create multiple
$users = User::factory(5)->create();

// Create with state
$student = User::factory()->student()->create();
$admin = User::factory()->admin()->create();

// Create with attributes
$user = User::factory()->create([
    'email' => 'custom@example.com',
]);
```

---

## Coverage Areas

### Recommended Test Coverage

| Area | Coverage | Status |
|------|----------|--------|
| Authentication | 100% | ✓ Core |
| Authorization | 100% | ✓ Core |
| Application workflow | 90% | ✓ Comprehensive |
| Eligibility checking | 95% | ✓ Critical |
| Merit calculation | 85% | ✓ Important |
| Document verification | 80% | ✓ Medium |
| Notifications | 70% | ✓ Medium |
| Budget allocation | 75% | ✓ Medium |
| Validation | 90% | ✓ High priority |
| Reporting | 60% | ⚠ Low coverage |

---

## Database Testing Considerations

### Schema Migrations in Tests

**Automatic:** Database schema runs automatically before each test

**Fresh Database:** Each test starts with clean database

**Transaction Rollback:** Tests wrapped in transactions (optional)

**Configuration:**
```php
// In phpunit.xml
<env name="DB_DATABASE" value=":memory:"/>
```

### SQLite Limitations

**Limitations for Testing:**
- No ENUM support (Laravel emulates)
- Limited JSON query functions
- Different string comparison (case-sensitive by default)

**Workarounds:**
- MySQL for more realistic testing
- Adjust tests for SQLite differences

---

## Running Setup Script

**Command:**
```bash
composer setup
# Runs:
# 1. composer install
# 2. php artisan key:generate
# 3. php artisan migrate --force
# 4. npm install
# 5. npm run build
```

**Manual Setup:**
```bash
# Install dependencies
composer install

# Generate app key
php artisan key:generate

# Run migrations
php artisan migrate

# Install frontend
npm install
npm run build

# Start development
php artisan serve
```

---

## Development Commands

**Start Dev Server + Queue + Logs:**
```bash
composer dev
# Runs:
# 1. php artisan serve (port 8000)
# 2. php artisan queue:listen (background queue processing)
# 3. php artisan pail --timeout=0 (live log streaming)
# 4. npm run dev (Vite frontend build)
```

**Manual Alternative:**
```bash
# Terminal 1: Web server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:listen

# Terminal 3: Frontend build
npm run dev

# Terminal 4: View logs
php artisan pail
```

---

## Continuous Integration Recommendations

**CI Pipeline (.github/workflows/tests.yml):**
```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_DATABASE: test
          MYSQL_ROOT_PASSWORD: root
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=3
    
    steps:
      - uses: actions/checkout@v2
      - uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2
      
      - run: composer install
      - run: php artisan key:generate --env=testing
      - run: php artisan migrate --env=testing
      - run: php artisan test
```

---

## Known Limitations

### Database Testing

1. **SQLite Limitations:**
   - ENUM constraints not enforced
   - Different string collation
   - Limited JSON functions

2. **Workaround:**
   - Use MySQL in CI pipeline
   - SQLite for quick local testing

### Queue Testing

1. **Sync Driver:**
   - Jobs execute immediately
   - No queue failure simulation
   - No retry testing

2. **Workaround:**
   - Create jobs table tests separately
   - Mock queue for failure scenarios

### Email Testing

1. **Array Driver:**
   - Emails stored in memory
   - No SMTP testing
   - No mail provider integration

2. **Workaround:**
   - Mock Mail facade
   - Integration test with real mailer (separate)

---

## Test Assertions

**Common Assertions:**
```php
// HTTP
$response->assertStatus(200);
$response->assertRedirect('/url');
$response->assertViewIs('view_name');
$response->assertViewHas('key', 'value');
$response->assertSee('text');

// Database
$this->assertDatabaseHas('table', ['field' => 'value']);
$this->assertDatabaseMissing('table', ['field' => 'value']);

// Authentication
$this->actingAs($user);
$this->assertAuthenticatedAs($user);
$this->assertGuest();

// Collections
$this->assertEquals(5, $collection->count());
$this->assertTrue($collection->contains('id', 1));
```

---

**Next Section:** [15-deployment-guide.md](15-deployment-guide.md)
