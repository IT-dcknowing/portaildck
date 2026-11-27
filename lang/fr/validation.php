<?php

// Messages de validation en français pour les formulaires du portail.
return [
    'required'    => 'Le champ « :attribute » est obligatoire.',
    'required_if' => 'Le champ « :attribute » est obligatoire.',
    'email'       => 'Le champ « :attribute » doit être une adresse e-mail valide.',
    'string'      => 'Le champ « :attribute » doit être un texte.',
    'numeric'     => 'Le champ « :attribute » doit être un nombre.',
    'integer'     => 'Le champ « :attribute » doit être un nombre entier.',
    'date'        => 'Le champ « :attribute » doit être une date valide.',
    'in'          => 'La valeur choisie pour « :attribute » est invalide.',
    'array'       => 'Le champ « :attribute » est invalide.',
    'boolean'     => 'Le champ « :attribute » est invalide.',
    'max' => [
        'numeric' => 'Le champ « :attribute » ne peut pas dépasser :max.',
        'string'  => 'Le champ « :attribute » ne peut pas dépasser :max caractères.',
        'array'   => 'Le champ « :attribute » ne peut pas contenir plus de :max éléments.',
        'file'    => 'Le fichier « :attribute » ne peut pas dépasser :max Ko.',
    ],
    'min' => [
        'numeric' => 'Le champ « :attribute » doit être au moins :min.',
        'string'  => 'Le champ « :attribute » doit contenir au moins :min caractères.',
        'array'   => 'Le champ « :attribute » doit contenir au moins :min éléments.',
        'file'    => 'Le fichier « :attribute » doit faire au moins :min Ko.',
    ],
    'attributes' => [
        'email' => 'e-mail', 'telephone' => 'téléphone', 'nom' => 'nom', 'ville' => 'ville',
        'capital' => 'capital', 'entreprise' => 'entreprise',
    ],
];
