<?php

declare (strict_types=1);
namespace SoftrewinNotificationDeskVendor\Jose\Component\KeyManagement\Analyzer;

use SoftrewinNotificationDeskVendor\Jose\Component\Core\Util\Ecc\Curve;
use SoftrewinNotificationDeskVendor\Jose\Component\Core\Util\Ecc\NistCurve;
use Override;
final readonly class ES512KeyAnalyzer extends ESKeyAnalyzer
{
    #[Override]
    protected function getAlgorithmName(): string
    {
        return 'ES512';
    }
    #[Override]
    protected function getCurveName(): string
    {
        return 'P-521';
    }
    #[Override]
    protected function getCurve(): Curve
    {
        return NistCurve::curve521();
    }
    #[Override]
    protected function getKeySize(): int
    {
        return 528;
    }
}
