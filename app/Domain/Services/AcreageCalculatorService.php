<?php

namespace App\Domain\Services;

use App\Helpers\Core\Result as Result;
use Frostybee\Valicomb\Validator;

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
            ['between', 1, 10000000]
        ],

        'length' => [
            'required',
            'numeric',
            ['between', 1, 10000000]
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

        'area_unit' => [
            'required',
            [
                'in',
                [
                    'mm^2',
                    'cm^2',
                    'dm^2',
                    'km^2',
                    'in^2',
                    'ft^2',
                    'yd^2',
                    'mi^2',
                    'a',
                    'da',
                    'ha',
                    'ac',
                    'sf'
                ],
                'ignoreCase' => true
            ]
        ],
    ];

    public function doPostAcreCalc(array $dimensions): Result
    {
        
        return Result::success("Computed successfully!");
    }
}
