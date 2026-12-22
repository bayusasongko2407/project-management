<?php
namespace App\Http\Resources\Engineering;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
/** @mixin \App\Models\EngineeringRequest */
final class ClientRequestResource extends JsonResource
{
    public function toArray(Request $request): array {
        return ['id'=>(string)$this->id,'number'=>$this->number,'requester_id'=>(string)$this->requester_id,'leader_id'=>$this->leader_id?(string)$this->leader_id:null,'department'=>$this->department,'title'=>$this->title,'request_date'=>$this->request_date,'background'=>$this->background,'current_condition'=>$this->current_condition,'expected_condition'=>$this->expected_condition,'scope'=>$this->scope,'location'=>$this->location,'priority'=>$this->priority,'required_date'=>$this->required_date,'status'=>$this->status,'decision_reason'=>$this->decision_reason,'version'=>$this->version];
    }
}
