<?php
/*
 * DATOS DEL BACKEND
 * Aquí viven solo los datos que PHP procesa (búsqueda de observaciones y
 * tipos de comentario). El resto del contenido se edita directo en index.html.
 */
return [
    'tipos' => ['cambio' => 'Cambio', 'duda' => 'Duda', 'idea' => 'Idea'],

    'observaciones' => [
        [
            'titulo'      => 'Falta de mantenimiento a la infraestructura',
            'comentarios' => ['Edificios con falta de pintura', 'Áreas verdes descuidadas', 'Poca iluminación en horario vespertino y nocturno'],
            'causas'      => ['Falta de presupuesto', 'Vandalización de las áreas', 'Falta de vigilancia y robos constantes', 'Falta de programas preventivos'],
        ],
        [
            'titulo'      => 'Contaminación del agua con basura',
            'comentarios' => ['Agua de consistencia turbulenta', 'Mal olor proveniente del estancamiento', 'Basura flotando en el agua'],
            'causas'      => ['Faltan dispensadores de basura suficientes y adecuados', 'Falta de cultura personal'],
        ],
        [
            'titulo'      => 'Flora nociva e invasiva',
            'comentarios' => ['Chamizos creciendo en la orilla de la laguna', 'Maleza alrededor de áreas de juegos y edificios'],
            'causas'      => ['Falta de mantenimiento', 'Bajo presupuesto del gobierno'],
        ],
        [
            'titulo'      => 'Desarrollo de fauna nociva',
            'comentarios' => ['Gran cantidad de mosquitos', 'Gran cantidad de aves silvestres'],
            'causas'      => ['Falta de fumigaciones', 'Falta de programas preventivos', 'Falta de vigilancia por parte del gobierno'],
        ],
    ],
];
