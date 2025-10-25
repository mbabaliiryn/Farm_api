<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffPayrollResource extends JsonResource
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
            'staff_id' => $this->staff_id,
            'gross_pay' => $this->gross_pay?number_format(round($this->gross_pay, 2)):0,
            'payee' => $this->payee?number_format(round($this->payee,2)):0,
            'nssf' => $this->nssf?number_format(round($this->nssf,2)):0,
            'user' => $this->user->name,
            'addedon' => Carbon::parse($this->created_at)->format("Y-m-d H:i:s a"),
        ];
    }
}
