<?php

declare(strict_types=1);

namespace App\Services;

final class OrdemServicoService
{
    public const PERFIS_ABRIR_OS = ['PCM', 'Gestor', 'Administrador'];

    public function perfilPodeAbrirOs(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_ABRIR_OS, true);
    }
}
