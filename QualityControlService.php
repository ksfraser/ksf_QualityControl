<?php
/**
 * FrontAccounting Quality Control Module
 *
 * Comprehensive quality control and assurance system based on webERP functionality.
 *
 * @package FA\Modules\QualityControl
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\QualityControl;

use FA\Events\EventDispatcherInterface;
use FA\Database\DBALInterface;
use FA\Services\InventoryService;
use Psr\Log\LoggerInterface;

/**
 * Quality Control Service
 *
 * Handles quality inspections, test definitions, and quality management
 */
class QualityControlService
{
    private DBALInterface $db;
    private EventDispatcherInterface $events;
    private LoggerInterface $logger;
    private InventoryService $inventoryService;

    public function __construct(
        DBALInterface $db,
        EventDispatcherInterface $events,
        LoggerInterface $logger,
        InventoryService $inventoryService
    ) {
        $this->db = $db;
        $this->events = $events;
        $this->logger = $logger;
        $this->inventoryService = $inventoryService;
    }

    /**
     * Create a QA test definition
     *
     * @param array $testData Test definition data
     * @return QATest The created QA test
     * @throws QualityControlException
     */
    public function createQATest(array $testData): QATest
    {
        $this->logger->info('Creating QA test definition', ['name' => $testData['name'] ?? '']);

        $this->validateQATestData($testData);

        // Get next test ID
        $testId = $this->getNextTestId();

        $qaTest = new QATest(
            $testId,
            $testData['name'],
            $testData['method'] ?? '',
            $testData['type'],
            $testData['units'] ?? '',
            $testData['defaultValue'] ?? '',
            (bool)($testData['numericValue'] ?? false)
        );

        // Set optional fields
        if (isset($testData['groupBy'])) {
            $qaTest->setGroupBy($testData['groupBy']);
        }
        if (isset($testData['showOnCert'])) {
            $qaTest->setShowOnCert((bool)$testData['showOnCert']);
        }
        if (isset($testData['showOnSpec'])) {
            $qaTest->setShowOnSpec((bool)$testData['showOnSpec']);
        }
        if (isset($testData['showOnTestPlan'])) {
            $qaTest->setShowOnTestPlan((bool)$testData['showOnTestPlan']);
        }
        if (isset($testData['active'])) {
            $qaTest->setActive((bool)$testData['active']);
        }

        // Save to database
        $this->saveQATest($qaTest);

        $this->events->dispatch(new QATestCreatedEvent($qaTest));

        $this->logger->info('QA test created successfully', ['testId' => $testId]);

        return $qaTest;
    }

    /**
     * Create a QA sample for testing
     *
     * @param array $sampleData Sample data
     * @return QASample The created QA sample
     * @throws QualityControlException
     */
    public function createQASample(array $sampleData): QASample
    {
        $this->logger->info('Creating QA sample', [
            'stockId' => $sampleData['stockId'] ?? '',
            'lotNumber' => $sampleData['lotNumber'] ?? ''
        ]);

        $this->validateQASampleData($sampleData);

        // Get next sample ID
        $sampleId = $this->getNextSampleId();

        $qaSample = new QASample(
            $sampleId,
            $sampleData['stockId'],
            $sampleData['lotNumber'] ?? '',
            new \DateTime($sampleData['sampleDate'] ?? 'now')
        );

        // Set optional fields
        if (isset($sampleData['identifier'])) {
            $qaSample->setIdentifier($sampleData['identifier']);
        }
        if (isset($sampleData['comments'])) {
            $qaSample->setComments($sampleData['comments']);
        }
        if (isset($sampleData['cert'])) {
            $qaSample->setCert($sampleData['cert']);
        }
        if (isset($sampleData['prodSpecKey'])) {
            $qaSample->setProdSpecKey($sampleData['prodSpecKey']);
        }

        // Save to database
        $this->saveQASample($qaSample);

        $this->events->dispatch(new QASampleCreatedEvent($qaSample));

        $this->logger->info('QA sample created successfully', ['sampleId' => $sampleId]);

        return $qaSample;
    }

    /**
     * Record test results for a sample
     *
     * @param int $sampleId Sample ID
     * @param array $testResults Array of test results [testId => result]
     * @throws QualityControlException
     */
    public function recordTestResults(int $sampleId, array $testResults): void
    {
        $this->logger->info('Recording test results', [
            'sampleId' => $sampleId,
            'testCount' => count($testResults)
        ]);

        $sample = $this->getQASample($sampleId);

        $this->db->beginTransaction();

        try {
            foreach ($testResults as $testId => $result) {
                $this->recordTestResult($sampleId, $testId, $result);
            }

            $this->db->commit();

            $this->events->dispatch(new TestResultsRecordedEvent($sample, $testResults));

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Get QA test by ID
     *
     * @param string $testId Test ID
     * @return QATest
     * @throws QualityControlException
     */
    public function getQATest(string $testId): QATest
    {
        $sql = "SELECT * FROM qatests WHERE testid = ?";
        $result = $this->db->fetchAssoc($sql, [$testId]);

        if (!$result) {
            throw new QualityControlException("QA test {$testId} not found");
        }

        $qaTest = new QATest(
            $result['testid'],
            $result['name'],
            $result['method'],
            $result['type'],
            $result['units'],
            $result['defaultvalue'],
            (bool)$result['numericvalue']
        );

        $qaTest->setGroupBy($result['groupby']);
        $qaTest->setShowOnCert((bool)$result['showoncert']);
        $qaTest->setShowOnSpec((bool)$result['showonspec']);
        $qaTest->setShowOnTestPlan((bool)$result['showontestplan']);
        $qaTest->setActive((bool)$result['active']);

        return $qaTest;
    }

    /**
     * Get QA sample by ID
     *
     * @param int $sampleId Sample ID
     * @return QASample
     * @throws QualityControlException
     */
    public function getQASample(int $sampleId): QASample
    {
        $sql = "SELECT * FROM qasamples WHERE sampleid = ?";
        $result = $this->db->fetchAssoc($sql, [$sampleId]);

        if (!$result) {
            throw new QualityControlException("QA sample {$sampleId} not found");
        }

        $qaSample = new QASample(
            (int)$result['sampleid'],
            $result['prodspeckey'], // Using prodspeckey as stockId for now
            $result['lotkey'] ?? '',
            new \DateTime($result['sampledate'])
        );

        $qaSample->setIdentifier($result['identifier']);
        $qaSample->setComments($result['comments']);
        $qaSample->setCert($result['cert']);

        return $qaSample;
    }

    /**
     * Get test results for a sample
     *
     * @param int $sampleId Sample ID
     * @return array Test results
     */
    public function getTestResults(int $sampleId): array
    {
        $sql = "SELECT q.*, t.name as test_name, t.units, t.type
                FROM qasampleresults q
                INNER JOIN qatests t ON q.testid = t.testid
                WHERE q.sampleid = ?
                ORDER BY q.testid";

        return $this->db->fetchAll($sql, [$sampleId]);
    }

    /**
     * Get QA tests by criteria
     *
     * @param array $filters Filters (active, type, etc.)
     * @return QATest[]
     */
    public function getQATests(array $filters = []): array
    {
        $sql = "SELECT * FROM qatests WHERE 1=1";
        $params = [];
        $conditions = [];

        if (isset($filters['active'])) {
            $conditions[] = "active = ?";
            $params[] = $filters['active'] ? 1 : 0;
        }

        if (isset($filters['type'])) {
            $conditions[] = "type = ?";
            $params[] = $filters['type'];
        }

        if (isset($filters['groupBy'])) {
            $conditions[] = "groupby = ?";
            $params[] = $filters['groupBy'];
        }

        $sql .= " " . implode(" AND ", $conditions);
        $sql .= " ORDER BY name";

        $results = $this->db->fetchAll($sql, $params);

        $qaTests = [];
        foreach ($results as $result) {
            $qaTest = new QATest(
                $result['testid'],
                $result['name'],
                $result['method'],
                $result['type'],
                $result['units'],
                $result['defaultvalue'],
                (bool)$result['numericvalue']
            );

            $qaTest->setGroupBy($result['groupby']);
            $qaTest->setShowOnCert((bool)$result['showoncert']);
            $qaTest->setShowOnSpec((bool)$result['showonspec']);
            $qaTest->setShowOnTestPlan((bool)$result['showontestplan']);
            $qaTest->setActive((bool)$result['active']);

            $qaTests[] = $qaTest;
        }

        return $qaTests;
    }

    /**
     * Validate QA test data
     *
     * @param array $data
     * @throws QualityControlException
     */
    private function validateQATestData(array $data): void
    {
        if (empty($data['name'])) {
            throw new QualityControlException("QA test name is required");
        }

        if (strlen($data['name']) > 50) {
            throw new QualityControlException("QA test name must be 50 characters or less");
        }

        if (empty($data['type'])) {
            throw new QualityControlException("QA test type is required");
        }

        // Check for duplicate names
        if (isset($data['testId'])) {
            $sql = "SELECT COUNT(*) as count FROM qatests WHERE name = ? AND testid != ?";
            $result = $this->db->fetchAssoc($sql, [$data['name'], $data['testId']]);
        } else {
            $sql = "SELECT COUNT(*) as count FROM qatests WHERE name = ?";
            $result = $this->db->fetchAssoc($sql, [$data['name']]);
        }

        if ($result['count'] > 0) {
            throw new QualityControlException("QA test name already exists");
        }
    }

    /**
     * Validate QA sample data
     *
     * @param array $data
     * @throws QualityControlException
     */
    private function validateQASampleData(array $data): void
    {
        if (empty($data['stockId'])) {
            throw new QualityControlException("Stock ID is required for QA sample");
        }

        // Validate stock item exists
        $sql = "SELECT stockid FROM stockmaster WHERE stockid = ?";
        $result = $this->db->fetchAssoc($sql, [$data['stockId']]);

        if (!$result) {
            throw new QualityControlException("Stock item {$data['stockId']} not found");
        }
    }

    /**
     * Get next test ID
     *
     * @return string
     */
    private function getNextTestId(): string
    {
        $sql = "SELECT MAX(CAST(testid AS UNSIGNED)) + 1 as next_id FROM qatests";
        $result = $this->db->fetchAssoc($sql);

        return (string)($result['next_id'] ?? 1);
    }

    /**
     * Get next sample ID
     *
     * @return int
     */
    private function getNextSampleId(): int
    {
        $sql = "SELECT MAX(sampleid) + 1 as next_id FROM qasamples";
        $result = $this->db->fetchAssoc($sql);

        return $result['next_id'] ?? 1;
    }

    /**
     * Save QA test to database
     *
     * @param QATest $qaTest
     */
    private function saveQATest(QATest $qaTest): void
    {
        $sql = "INSERT INTO qatests (
                    testid, name, method, groupby, units, type, defaultvalue,
                    numericvalue, showoncert, showonspec, showontestplan, active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $qaTest->getTestId(),
            $qaTest->getName(),
            $qaTest->getMethod(),
            $qaTest->getGroupBy(),
            $qaTest->getUnits(),
            $qaTest->getType(),
            $qaTest->getDefaultValue(),
            $qaTest->isNumericValue() ? 1 : 0,
            $qaTest->isShowOnCert() ? 1 : 0,
            $qaTest->isShowOnSpec() ? 1 : 0,
            $qaTest->isShowOnTestPlan() ? 1 : 0,
            $qaTest->isActive() ? 1 : 0
        ]);
    }

    /**
     * Save QA sample to database
     *
     * @param QASample $qaSample
     */
    private function saveQASample(QASample $qaSample): void
    {
        $sql = "INSERT INTO qasamples (
                    sampleid, prodspeckey, lotkey, identifier, comments,
                    cert, sampledate
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $this->db->executeUpdate($sql, [
            $qaSample->getSampleId(),
            $qaSample->getStockId(),
            $qaSample->getLotNumber(),
            $qaSample->getIdentifier(),
            $qaSample->getComments(),
            $qaSample->getCert(),
            $qaSample->getSampleDate()->format('Y-m-d')
        ]);
    }

    /**
     * Record individual test result
     *
     * @param int $sampleId
     * @param string $testId
     * @param mixed $result
     */
    private function recordTestResult(int $sampleId, string $testId, $result): void
    {
        // Check if result already exists
        $sql = "SELECT COUNT(*) as count FROM qasampleresults
                WHERE sampleid = ? AND testid = ?";
        $existing = $this->db->fetchAssoc($sql, [$sampleId, $testId]);

        if ($existing['count'] > 0) {
            // Update existing result
            $sql = "UPDATE qasampleresults SET result = ?, testdate = NOW()
                    WHERE sampleid = ? AND testid = ?";
            $this->db->executeUpdate($sql, [$result, $sampleId, $testId]);
        } else {
            // Insert new result
            $sql = "INSERT INTO qasampleresults (sampleid, testid, result, testdate)
                    VALUES (?, ?, ?, NOW())";
            $this->db->executeUpdate($sql, [$sampleId, $testId, $result]);
        }
    }
}