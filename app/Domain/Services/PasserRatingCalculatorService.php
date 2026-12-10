<?php

namespace App\Domain\Services;

use App\Helpers\Core\Result;
use Frostybee\Valicomb\Validator;

class PasserRatingCalculatorService
{
    /**
     * private Valicomb rule array
     * @var array
     */
    private const CALC_RULES = [
        'attempts' => [
            'required',
            'numeric',
            'positive',
            'integer'
        ],
        'completions' => [
            'required',
            'numeric',
            'positive',
            'integer'
        ],
        'yards' => [
            'required',
            'numeric',
            'integer'
        ],
        'touchdowns' => [
            'required',
            'numeric',
            'integer',
            ['min', 0]
        ],
        'interceptions' => [
            'required',
            'numeric',
            'integer',
            ['min', 0]
        ]
    ];
    /**
     * The function to validate the passer rating calculation
     * @param array $payload
     * @return Result
     */
    public function doPasserRatingCalc(array $payload): Result
    {
        $val = new Validator($payload);
        $val->forFields(self::CALC_RULES);
        if (!$val->validate()) {
            return Result::failure("Your calculation had one or more errors!", $val->errors());
        }
        if ($payload['completions'] > $payload['attempts']) {
            return Result::failure("Completions can't be bigger than attempts!", ["Completions: " . $payload['completions'], "Attempts: " . $payload['attempts']]);
        }
        $result = $this->calculatePasserRating(
            $payload['attempts'],
            $payload['completions'],
            $payload['yards'],
            $payload['touchdowns'],
            $payload['interceptions']
        );
        return Result::success("A successful computation!", $result);
    }

    /**
     * Function that handles the calculation of both professional and collegiate passer ratings
     * @param int $attempts
     * @param int $completions
     * @param int $yards
     * @param int $touchdowns
     * @param int $interceptions
     * @return array{"NCAA Rating: ": float, "NFL/CFL Rating: ": float|int}
     */
    private function calculatePasserRating(int $attempts, int $completions, int $yards, int $touchdowns, int $interceptions): array
    {
        $listNFLFormulas = [
            $compNFLFormula = (($completions / $attempts) - 0.3) * 5,
            $yardNFLFormula = (($yards / $attempts) - 3) * 0.25,
            $touchdownNFLFormula = ($touchdowns / $attempts) * 20,
            $interceptNFLFormula = 2.375 - ($interceptions / $attempts) * 25
        ];
        foreach ($listNFLFormulas as &$value) {
            if ($value < 0) {
                $value = 0;
            } elseif ($value > 2.375) {
                $value = 2.375;
            }
        }
        $ratingNFL = round(((array_sum($listNFLFormulas) / 6) * 100), 2);
        $ratingNCAA = round((((8.4 * $yards) + (330 * $touchdowns) + (100 * $completions) - (200 * $interceptions)) / $attempts), 2);

        return [
            "NFL/CFL Rating: " => $ratingNFL,
            "NCAA Rating: " => $ratingNCAA
        ];
    }
}
