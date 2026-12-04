<?php

namespace App\Domain\Services;

use App\Helpers\Core\Result as Result;
use Frostybee\Valicomb\Validator;

/**
 * This class handles the conversion, validation and calculation of calculating acreage
 */
class AcreageCalculatorService
{
    /**
     * Constant private validation rule array using Valicomb
     * @var array
     */
    private const CALC_RULES = [
        'width' => [
            'required',
            'numeric',
            'positive',
            ['between', 0.000001, 10000000]
        ],

        'length' => [
            'required',
            'numeric',
            'positive',
            ['between', 0.000001, 10000000]
        ],

        'length_unit' => [
            'required',
            [
                'in',
                [
                    'mm',
                    'cm',
                    'm',
                    'km',
                    'in',
                    'ft',
                    'yd',
                    'mi',
                    'nmi'
                ],
                'ignoreCase' => true
            ]
        ],

        'width_unit' => [
            'required',
            [
                'in',
                [
                    'mm',
                    'cm',
                    'm',
                    'km',
                    'in',
                    'ft',
                    'yd',
                    'mi',
                    'nmi'
                ],
                'ignoreCase' => true
            ]
        ],

        'area_unit' => [
            'required',
            [
                'in',
                [
                    'mm^2',
                    'cm^2',
                    'dm^2',
                    'm^2',
                    'km^2',
                    'in^2',
                    'ft^2',
                    'yd^2',
                    'mi^2',
                    'a',
                    'da',
                    'ha',
                    'ac',
                ],
                'ignoreCase' => true
            ]
        ],
    ];

    /**
     * Constant that has conversion of computed length or width unit to meters
     * @var array
     */
    private const UNIT_TO_METERS = [
        'mm' => 0.001,
        'cm' => 0.01,
        'm' => 1,
        'km' => 1000,
        'in' => 0.0254,
        'ft' => 0.3048,
        'yd' => 0.9144,
        'mi' => 1609.344,
        'nmi' => 1852
    ];

    /**
     * Constant that has conversion of computed area to square meters
     * @var array
     */
    private const AREA_UNIT_TO_METERS_SQUARED = [
        'mm^2' => 0.000001,
        'cm^2' => 0.0001,
        'dm^2' => 0.01,
        'm^2' => 1,
        'km^2' => 1000000,
        'in^2' => 0.00064516,
        'ft^2' => 0.09290304,
        'yd^2' => 0.83612736,
        'mi^2' => 2589988.110336,
        'a' => 100,
        'da' => 1000,
        'ha' => 10000,
        'ac' => 4046.8564224
    ];

    /**
     * Handles the validation of the calculation's units and numbers before sending it off as a post request
     * @param array $payload
     * @return Result
     */
    public function doPostAcreCalc(array $payload): Result
    {
        if (empty($payload)) {
            return Result::failure("The request body cannot be empty!", []);
        }
        $validator = new Validator($payload);
        $validator->forFields(self::CALC_RULES);
        if (!$validator->validate()) {
            return Result::failure("Check if the units are correct and if you inputted actual non-negative numeric values!", $validator->errors());
        }
        $result = $this->calculateAcreage(
            $payload["length"],
            $payload["width"],
            $payload["length_unit"],
            $payload["width_unit"],
            $payload["area_unit"]
        );
        return Result::success("Computed successfully!", $result);
    }

    /**
     * Helper function to help converting and calculating the acreage
     * @param float $length
     * @param float $width
     * @param string $lengthUnit
     * @param string $widthUnit
     * @param string $areaUnit
     * @return float
     */
    private function calculateAcreage(float $length, float $width, string $lengthUnit, string $widthUnit, string $areaUnit): float
    {
        return round(((self::UNIT_TO_METERS[strtolower($lengthUnit)] * $length) * (self::UNIT_TO_METERS[strtolower($widthUnit)] * $width)) / self::AREA_UNIT_TO_METERS_SQUARED[$areaUnit], 3);
    }
}
