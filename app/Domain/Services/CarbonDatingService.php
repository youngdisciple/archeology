<?php

namespace App\Domain\Services;
use App\Domain\Models\ArtifactsModel;
use App\Helpers\Core\Result;
use Frostybee\Valicomb\Validator;

class CarbonDatingService extends BaseService
{
    public function __construct() {}

    private function validatePayload(array $payload) {

    }

    public function carbonDatingAge(float $percentRemaining): float
    {
        $res = round(5730 * log(100 / $percentRemaining) / log(2));

        return $res;
    }

    public function doComputeCarbonDating(array $payload): Result
    {
        $v = new Validator($payload);

        $v->forFields([
            'percentage_remaining' => ['required', 'integer', ['between', 0, 100]]
        ]);

        $v->strict();

        if ($v->validate()) {
            $years = $this->carbonDatingAge($payload['percentage_remaining']);
            return Result::success('Successfully computed!', $years);
        } else {
            return Result::failure('Error computing carbon dating.', $v->errors());
        }
    }
}
