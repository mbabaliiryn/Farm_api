<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffResource extends JsonResource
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
            'name' => $this->name,
            'name1' => $this->name." - " . $this->contact,
            'contact' => $this->contact,
            'other_contact' => $this->other_contact,
            'gender' => $this->gender,
            'email' => $this->email,
            'address' => $this->address,
            'position_id' => $this->staff_position_id,
            'position' => $this->position?$this->position->name:'Not given',
            'nin' => $this->nin,
            'nok' => $this->nok,
            'nok_contact' => $this->nok_contact,
            'join_date' => $this->join_date,
            'does_delivery' => $this->does_delivery,
            'user' => $this->user,
            'addedon' => Carbon::parse($this->created_at)->format("Y-m-d H:i:s a"),
        ];
    }
}
