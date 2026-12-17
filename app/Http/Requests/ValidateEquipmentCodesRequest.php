<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ValidateEquipmentCodesRequest extends FormRequest
{
    public function validationData(): array
    {
        // Decodificar sin convertir objetos JSON con claves numéricas en listas.
        $codes = json_decode($this->getContent())->codigos ?? null;

        if (! is_array($codes)) {
            return ['codigos' => $codes];
        }

        return ['codigos' => array_map(
            static fn ($code) => is_string($code) ? Str::upper(Str::trim($code)) : $code,
            $codes,
        )];
    }

    public function rules(): array
    {
        return [
            'codigos' => ['bail', 'required', 'array', 'list'],
            'codigos.*' => ['bail', 'required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigos.required' => 'Debes enviar una lista no vacía de códigos.',
            'codigos.array' => 'Los códigos deben enviarse en una lista JSON.',
            'codigos.list' => 'Los códigos deben enviarse en una lista JSON.',
            'codigos.*.required' => 'El código de la posición :position no puede estar vacío.',
            'codigos.*.string' => 'El código de la posición :position debe ser una cadena de texto.',
            'codigos.*.max' => 'El código de la posición :position no puede superar los 50 caracteres.',
        ];
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_values(array_unique($this->validated('codigos')));
    }
}
