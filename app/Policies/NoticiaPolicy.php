<?php

namespace App\Policies;

use App\Models\Noticia;
use App\Models\User;

class NoticiaPolicy
{
    /**
     * Quien tiene "editar noticias" (Administrator, Editor) edita cualquiera;
     * quien solo puede crearlas (Reportero) edita únicamente las suyas.
     */
    public function update(User $user, Noticia $noticia): bool
    {
        if ($user->can('editar noticias')) {
            return true;
        }

        return $user->can('crear noticias') && $noticia->user_id === $user->id;
    }

    public function delete(User $user, Noticia $noticia): bool
    {
        return $user->can('eliminar noticias');
    }
}
