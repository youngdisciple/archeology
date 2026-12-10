<?php

namespace App\Domain\Services;
use App\Helpers\Core\Result as Result;
use Frostybee\Valicomb\Validator;

class VisitService
{
    function calculateVisit(array $visitInfo) : Result
    {
        $visitors = $visitInfo['visitors'];
        $ticketPrice = $visitInfo['ticketPrice'];
        $discount= $visitInfo['discount'];
        $donation= $visitInfo['donation'];
        $currency = $visitInfo['currency'];

        $info = [
            "visitors" => $visitors,
            "ticketPrice" => $ticketPrice,
            "discount" => $discount,
            "donation" => $donation,
            "currency" => $currency
        ];

        //validation
        $rules = [
            'visitors' => ['required', ['regex', '/^[1-9]\d*$/']],
            'ticketPrice' => ['required', ['regex', '/^\d+(\.\d{1,2})?$/D']],
            'discount' => ['required', ['regex', '/^(0(\.\d{1,2})?|1(\.0{1,2})?)$/D']],
            'donation' => ['required', ['regex', '/^\d+(\.\d{1,2})?$/D']],
            'currency' => ['required', ['regex', '/^(CAD|USD)$/D']]
        ];

        $v = new Validator($info);
        $v->forFields($rules);

        if ($v->validate()){
            $discountedTicket = ($ticketPrice / 100) * $discount;
            $total = round(($visitors * ($ticketPrice - $discountedTicket) + $donation), 2);

            if ($currency == "USD"){
                $usdTotal = $total * 0.7;
                $total = round($usdTotal, 2);
            }

            return Result::success("Your visit's total is: ", $total);
        } else {
            $errors[] = $v->getErrors();

            return Result::failure("Error ", $errors);
        }
    }
}
