<?php

namespace App\Engineering;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class RequestSelfReviewDenied extends HttpException
{
    public function __construct()
    {
        parent::__construct(403, 'Anda tidak dapat memverifikasi atau memutuskan permintaan sendiri. Gunakan akun petugas lain sesuai perannya.');
    }
}
