<?php

namespace App\Http\Controllers\Auth;

/** Primeiro acesso: igual à troca de senha, mas com o link de convite. */
class InvitationController extends ResetPasswordController
{
    protected const BROKER = 'invitations';

    protected const ACTION = '/convite';
}
