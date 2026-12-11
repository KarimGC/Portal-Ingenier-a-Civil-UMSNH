<?php

declare(strict_types=1);

function registrarValidacion(PDO $pdo, int $idMaterial, int $idProfesor): int
{
    $stmt = $pdo->prepare('INSERT INTO validaciones (id_material, id_profesor) VALUES (:mat, :prof)');
    $stmt->execute([
        ':mat' => $idMaterial,
        ':prof' => $idProfesor,
    ]);
    return (int)$pdo->lastInsertId();
}
