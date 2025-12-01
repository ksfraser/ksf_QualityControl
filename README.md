# Quality Control Module for FrontAccounting

Comprehensive quality control and assurance system for manufacturing and service industries based on webERP QA functionality.

## Features

- **Quality Inspections**: Incoming, in-process, and final product inspections
- **Quality Standards**: Configurable quality standards and specifications
- **QA Test Management**: Define and manage quality test definitions
- **Sample Management**: Create and track QA samples with lot/serial traceability
- **Test Result Recording**: Record and track test results against specifications
- **Non-conformance Tracking**: Track and manage quality issues
- **Corrective Actions**: CAPA (Corrective and Preventive Action) management
- **Quality Metrics**: Quality performance dashboards and reporting
- **Supplier Quality**: Supplier quality performance tracking
- **Audit Management**: Internal and external audit management

## Architecture

### Core Components

- **QualityControlService.php**: Main quality control service
- **Entities.php**: Entity classes (QATest, QASample)
- **Events.php**: PSR-14 compatible event classes
- **QualityControlException.php**: Module-specific exceptions

### Key Services

```php
// Quality Control Service
$qcService = new QualityControlService($db, $events, $logger, $inventory);

// Create QA test definition
$qaTest = $qcService->createQATest([
    'name' => 'Hardness Test',
    'method' => 'Rockwell B',
    'type' => 'Mechanical',
    'units' => 'HRB',
    'numericValue' => true,
    'defaultValue' => '80',
    'showOnCert' => true
]);

// Create QA sample
$qaSample = $qcService->createQASample([
    'stockId' => 'STEEL001',
    'lotNumber' => 'LOT2025001',
    'sampleDate' => '2025-01-15',
    'identifier' => 'SAMPLE001'
]);

// Record test results
$qcService->recordTestResults(1, [
    '1' => '85.5',  // Test ID 1 result
    '2' => 'Pass'   // Test ID 2 result
]);
```

## Requirements

- FrontAccounting 2.4+
- PHP 8.0+
- PSR-14 Event Dispatcher
- Doctrine DBAL
- PSR-3 Logger

## Installation

1. Ensure the module directory is in `modules/QualityControl/`
2. The module will auto-register through FA's module system
3. Required database tables are created automatically during first use

## Usage

### Managing QA Tests

```php
// Get service instance
$qcService = $fa->getModule('QualityControl')->getQualityControlService();

// Create a new QA test
$testData = [
    'name' => 'Tensile Strength',
    'method' => 'ASTM E8',
    'type' => 'Mechanical',
    'units' => 'MPa',
    'numericValue' => true,
    'defaultValue' => '400',
    'groupBy' => 'Material',
    'showOnCert' => true,
    'showOnSpec' => true,
    'active' => true
];

$qaTest = $qcService->createQATest($testData);

// Get existing tests
$activeTests = $qcService->getQATests(['active' => true, 'type' => 'Mechanical']);
```

### Sample and Testing Workflow

```php
// Create a sample for testing
$sampleData = [
    'stockId' => 'ALLOY001',
    'lotNumber' => 'LOT2025001',
    'sampleDate' => date('Y-m-d'),
    'identifier' => 'SAMPLE001',
    'comments' => 'Random sample from production batch'
];

$qaSample = $qcService->createQASample($sampleData);

// Record test results
$testResults = [
    '1' => '420.5',    // Tensile strength result
    '2' => 'Pass',     // Visual inspection result
    '3' => '98.5'      // Hardness result
];

$qcService->recordTestResults($qaSample->getSampleId(), $testResults);

// Retrieve test results
$results = $qcService->getTestResults($qaSample->getSampleId());
```

### Quality Reporting

```php
// Get samples by date range
$samples = $qcService->getQASamples([
    'fromDate' => '2025-01-01',
    'toDate' => '2025-01-31',
    'stockId' => 'ALLOY001'
]);

// Generate quality metrics
$metrics = $qcService->getQualityMetrics([
    'stockId' => 'ALLOY001',
    'dateFrom' => '2025-01-01',
    'dateTo' => '2025-01-31'
]);
```

## Database Tables

The module integrates with existing FA tables and creates QA-specific tables:

- `qatests`: QA test definitions
- `qasamples`: QA samples for testing
- `qasampleresults`: Test results for samples
- `stockmaster`: Item master data (integration)
- `stockmoves`: Stock movements (integration)

### QA Tests Table Structure
```sql
CREATE TABLE qatests (
    testid VARCHAR(10) PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    method VARCHAR(50),
    groupby VARCHAR(20),
    units VARCHAR(20),
    type VARCHAR(20) NOT NULL,
    defaultvalue VARCHAR(50),
    numericvalue TINYINT DEFAULT 0,
    showoncert TINYINT DEFAULT 0,
    showonspec TINYINT DEFAULT 0,
    showontestplan TINYINT DEFAULT 0,
    active TINYINT DEFAULT 1
);
```

### QA Samples Table Structure
```sql
CREATE TABLE qasamples (
    sampleid INT PRIMARY KEY AUTO_INCREMENT,
    prodspeckey VARCHAR(20),  -- Stock ID
    lotkey VARCHAR(20),      -- Lot/Serial number
    identifier VARCHAR(10),
    comments VARCHAR(255),
    cert VARCHAR(20),
    sampledate DATE NOT NULL
);
```

### QA Sample Results Table Structure
```sql
CREATE TABLE qasampleresults (
    sampleid INT,
    testid VARCHAR(10),
    result VARCHAR(50),
    testdate DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (sampleid, testid),
    FOREIGN KEY (sampleid) REFERENCES qasamples(sampleid),
    FOREIGN KEY (testid) REFERENCES qatests(testid)
);
```

## Integration Points

### Events
- `QATestCreatedEvent`: Fired when QA test is created
- `QASampleCreatedEvent`: Fired when QA sample is created
- `TestResultsRecordedEvent`: Fired when test results are recorded

### Services
- Integrates with InventoryService for stock validation
- Uses EventDispatcher for extensibility
- Leverages PSR-3 Logger for audit trails

## Quality Control Workflow

1. **Test Definition**: Define quality tests and specifications
2. **Sample Creation**: Create samples from production batches
3. **Testing**: Perform tests according to defined methods
4. **Result Recording**: Record test results against specifications
5. **Analysis**: Analyze results for trends and issues
6. **Reporting**: Generate quality reports and certificates

## Test Types

### Supported Test Types
- **Mechanical**: Hardness, tensile strength, impact resistance
- **Chemical**: Composition analysis, contamination testing
- **Physical**: Dimensional checks, weight verification
- **Visual**: Appearance, finish quality
- **Performance**: Functional testing, endurance tests

### Test Result Types
- **Numeric**: Measured values with units (e.g., "85.5 HRB")
- **Pass/Fail**: Boolean results (e.g., "Pass", "Fail")
- **Text**: Descriptive results (e.g., "Slight discoloration")

## Future Enhancements

- Statistical process control (SPC) charts
- Automated inspection systems integration
- Quality management software integration
- ISO compliance reporting and audit trails
- Root cause analysis tools
- Supplier quality scorecards
- Automated non-conformance workflows
- Integration with manufacturing execution systems
- Real-time quality dashboards
- Predictive quality analytics