<?php
/**
 * Quality Control Events
 */

namespace FA\Modules\QualityControl;

use FA\Events\Event;

/**
 * QA Test Created Event
 */
class QATestCreatedEvent extends Event
{
    private QATest $qaTest;

    public function __construct(QATest $qaTest)
    {
        $this->qaTest = $qaTest;
    }

    public function getQATest(): QATest
    {
        return $this->qaTest;
    }
}

/**
 * QA Sample Created Event
 */
class QASampleCreatedEvent extends Event
{
    private QASample $qaSample;

    public function __construct(QASample $qaSample)
    {
        $this->qaSample = $qaSample;
    }

    public function getQASample(): QASample
    {
        return $this->qaSample;
    }
}

/**
 * Test Results Recorded Event
 */
class TestResultsRecordedEvent extends Event
{
    private QASample $qaSample;
    private array $testResults;

    public function __construct(QASample $qaSample, array $testResults)
    {
        $this->qaSample = $qaSample;
        $this->testResults = $testResults;
    }

    public function getQASample(): QASample
    {
        return $this->qaSample;
    }

    public function getTestResults(): array
    {
        return $this->testResults;
    }
}