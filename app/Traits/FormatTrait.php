<?php

namespace App\Traits;

//Laravel no tiene sistema de herencia  para no romper la funcionalidad base del modelo Eloquent utilizamos Trait
trait FormatTrait
{
    // Convertir los resultados de AS400 a UTF-8
    public function prepareArrayForJson(array $data): array
    {
        $cleanData = [];
        foreach ($data as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $cleanData[$key] = $this->prepareArrayForJson((array) $value); // Si recibe arrays u objetos anidados
            } elseif (is_string($value)) {
                $cleanData[$key] = mb_convert_encoding(trim($value), 'UTF-8'); //Elimina espacios en blanco al inicio y al final de la cadena con trim()
            } else {
                $cleanData[$key] = $value;
            }
        }
        return $cleanData;
    }

    ///urldecode 

    // private function convertToUtf8($data)
    // {
    //     if (is_array($data)) {
    //         foreach ($data as $key => $value) {
    //             $data[$key] = $this->convertToUtf8($value);
    //         }
    //     } elseif (is_object($data)) {
    //         $data = (array) $data;
    //         foreach ($data as $key => $value) {
    //             $data[$key] = $this->convertToUtf8($value);
    //         }
    //     } elseif (is_string($data)) {
    //         // Convertir a UTF-8 si es una cadena
    //         return mb_convert_encoding($data, 'UTF-8', 'auto');
    //     }
    //     return $data;
    // }
}
