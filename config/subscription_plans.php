<?php

return [
    'basic' => [
        'name' => 'Básico',
        'tagline' => 'Todo lo esencial para organizar un gimnasio.',
        'monthly_price' => 499,
        'member_limit' => 5000,
        'branch_label' => '1 sede',
        'featured' => false,
        'features' => [
            ['text' => 'Hasta 5,000 miembros registrados', 'available' => true],
            ['text' => '1 sede', 'available' => true],
            ['text' => 'Perfiles y vigencia de membresías', 'available' => true],
            ['text' => 'Rutinas y control de asistencias', 'available' => true],
            ['text' => 'Registro de entrada con lector de huella compatible', 'available' => false],
        ],
    ],
    'fitness' => [
        'name' => 'Fitness',
        'tagline' => 'Más capacidad y beneficios para gimnasios en crecimiento.',
        'monthly_price' => 1499,
        'member_limit' => 25000,
        'branch_label' => 'Hasta 5 sedes',
        'featured' => true,
        'features' => [
            ['text' => 'Hasta 25,000 miembros registrados', 'available' => true],
            ['text' => 'Operación en hasta 5 sedes', 'available' => false],
            ['text' => 'Membresía con acceso entre sedes afiliadas', 'available' => false],
            ['text' => 'Clases, reservas y lista de espera', 'available' => false],
            ['text' => 'Beneficios de amenidades, como regaderas', 'available' => false],
            ['text' => 'Reportes y roles para entrenadores', 'available' => false],
        ],
    ],
    'enterprise' => [
        'name' => 'Empresarial',
        'tagline' => 'Control avanzado para cadenas y operaciones de gran escala.',
        'monthly_price' => 4999,
        'member_limit' => 100000,
        'branch_label' => 'Sedes ilimitadas',
        'featured' => false,
        'features' => [
            ['text' => 'Hasta 100,000 miembros, ampliable con cotización', 'available' => true],
            ['text' => 'Sedes ilimitadas y control centralizado', 'available' => false],
            ['text' => 'Todo lo incluido en Fitness', 'available' => false],
            ['text' => 'Rutinas y planes de alimentación personalizados con IA', 'available' => false],
            ['text' => 'Asistente de IA para entrenadores y miembros', 'available' => false],
            ['text' => 'Integración de huella, QR y control de acceso', 'available' => false],
            ['text' => 'Reportes avanzados, API y soporte prioritario', 'available' => false],
        ],
    ],
];
