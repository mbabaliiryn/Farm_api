<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class SalaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'staff' => $this->staff->name,
            'month_year' => Carbon::parse($this->month_year)->format("Y-m"),
            'amount_paid' => $this->amount_paid?number_format(round($this->amount_paid, 2)):0,
            'date' => $this->date,
            'mode' => $this->mode,
            'user' => $this->user->name,
            'addedon' => Carbon::parse($this->created_at)->format("Y-m-d H:i:s a"),
        ];
    }
}
