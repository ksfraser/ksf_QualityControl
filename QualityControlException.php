<?php
/**
 * Quality Control Exception
 */

namespace FA\Modules\QualityControl;

/**
 * Quality Control specific exception
 */
class QualityControlException extends \Exception
{
    public function __construct(string $message = "", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}