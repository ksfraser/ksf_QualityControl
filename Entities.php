<?php
/**
 * Quality Control Entities
 */

namespace FA\Modules\QualityControl;

/**
 * QA Test Entity
 */
class QATest
{
    private string $testId;
    private string $name;
    private string $method;
    private string $groupBy;
    private string $units;
    private string $type;
    private string $defaultValue;
    private bool $numericValue;
    private bool $showOnCert;
    private bool $showOnSpec;
    private bool $showOnTestPlan;
    private bool $active;

    public function __construct(
        string $testId,
        string $name,
        string $method,
        string $type,
        string $units,
        string $defaultValue,
        bool $numericValue
    ) {
        $this->testId = $testId;
        $this->name = $name;
        $this->method = $method;
        $this->type = $type;
        $this->units = $units;
        $this->defaultValue = $defaultValue;
        $this->numericValue = $numericValue;
        $this->showOnCert = false;
        $this->showOnSpec = false;
        $this->showOnTestPlan = false;
        $this->active = true;
    }

    public function getTestId(): string { return $this->testId; }
    public function getName(): string { return $this->name; }
    public function getMethod(): string { return $this->method; }
    public function getGroupBy(): string { return $this->groupBy ?? ''; }
    public function getUnits(): string { return $this->units; }
    public function getType(): string { return $this->type; }
    public function getDefaultValue(): string { return $this->defaultValue; }
    public function isNumericValue(): bool { return $this->numericValue; }
    public function isShowOnCert(): bool { return $this->showOnCert; }
    public function isShowOnSpec(): bool { return $this->showOnSpec; }
    public function isShowOnTestPlan(): bool { return $this->showOnTestPlan; }
    public function isActive(): bool { return $this->active; }

    public function setGroupBy(string $groupBy): self
    {
        $this->groupBy = $groupBy;
        return $this;
    }

    public function setShowOnCert(bool $show): self
    {
        $this->showOnCert = $show;
        return $this;
    }

    public function setShowOnSpec(bool $show): self
    {
        $this->showOnSpec = $show;
        return $this;
    }

    public function setShowOnTestPlan(bool $show): self
    {
        $this->showOnTestPlan = $show;
        return $this;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }
}

/**
 * QA Sample Entity
 */
class QASample
{
    private int $sampleId;
    private string $stockId;
    private string $lotNumber;
    private string $identifier;
    private string $comments;
    private string $cert;
    private string $prodSpecKey;
    private \DateTime $sampleDate;

    public function __construct(
        int $sampleId,
        string $stockId,
        string $lotNumber,
        \DateTime $sampleDate
    ) {
        $this->sampleId = $sampleId;
        $this->stockId = $stockId;
        $this->lotNumber = $lotNumber;
        $this->sampleDate = $sampleDate;
    }

    public function getSampleId(): int { return $this->sampleId; }
    public function getStockId(): string { return $this->stockId; }
    public function getLotNumber(): string { return $this->lotNumber; }
    public function getIdentifier(): string { return $this->identifier ?? ''; }
    public function getComments(): string { return $this->comments ?? ''; }
    public function getCert(): string { return $this->cert ?? ''; }
    public function getProdSpecKey(): string { return $this->prodSpecKey ?? ''; }
    public function getSampleDate(): \DateTime { return $this->sampleDate; }

    public function setIdentifier(string $identifier): self
    {
        $this->identifier = $identifier;
        return $this;
    }

    public function setComments(string $comments): self
    {
        $this->comments = $comments;
        return $this;
    }

    public function setCert(string $cert): self
    {
        $this->cert = $cert;
        return $this;
    }

    public function setProdSpecKey(string $key): self
    {
        $this->prodSpecKey = $key;
        return $this;
    }
}