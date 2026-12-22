<?php
namespace App\Http\Requests\Engineering;
use Illuminate\Foundation\Http\FormRequest;
final class ClientRequestInput extends FormRequest
{
    public function authorize(): bool { return (bool)$this->user()?->can('requests.create'); }
    public function rules(): array {
        return ['title'=>'required|string|max:200','background'=>'required|string|max:10000','current_condition'=>'required|string|max:10000','expected_condition'=>'required|string|max:10000','scope'=>'required|string|max:10000','location'=>'required|string|max:200','priority'=>'required|in:normal,high,urgent','required_date'=>'required|date_format:Y-m-d','version'=>$this->isMethod('PATCH')?'required|integer|min:1':'prohibited'];
    }
}
